<?php

namespace App\Http\Controllers;

use App\Models\Bus;
use App\Models\Trajet;
use App\Models\Voyage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class VoyageController extends Controller
{
    public function index(): View
    {
        $voyages = Voyage::with(['trajet', 'bus'])
            ->whereHas('trajet', fn (Builder $query) => $query
                ->where('ville_depart', 'like', 'Essaouira%')
                ->where('destination', 'like', 'Essaouira%'))
            ->whereDoesntHave('arrets', fn (Builder $query) => $query
                ->where('lieu', 'not like', 'Essaouira%')
                ->where('lieu', '<>', 'Ghazoua'))
            ->orderBy('date_depart')
            ->get();

        return view('admin.voyages.index', compact('voyages'));
    }

    public function create(): View
    {
        return view('admin.voyages.create', $this->formData(new Voyage));
    }

    public function store(Request $request): RedirectResponse
    {
        $voyage = new Voyage;
        $this->enregistrer($request, $voyage);

        return redirect()->route('voyages.show', $voyage)->with('success', 'Voyage ajouté.');
    }

    public function show(Voyage $voyage): View
    {
        abort_unless($this->isLocalVoyage($voyage), 404);

        $voyage->load(['trajet', 'bus', 'arrets']);

        return view('admin.voyages.show', compact('voyage'));
    }

    public function edit(Voyage $voyage): View
    {
        abort_unless($this->isLocalVoyage($voyage), 404);

        return view('admin.voyages.edit', $this->formData($voyage));
    }

    public function update(Request $request, Voyage $voyage): RedirectResponse
    {
        $this->enregistrer($request, $voyage);

        return redirect()->route('voyages.show', $voyage)->with('success', 'Voyage modifié.');
    }

    private function formData(Voyage $voyage): array
    {
        $trajets = Trajet::query()
            ->where('ville_depart', 'like', 'Essaouira%')
            ->where('destination', 'like', 'Essaouira%')
            ->orderBy('ville_depart')
            ->orderBy('destination')
            ->get();
        $voyage->loadMissing(['trajet', 'arrets']);
        $arrets = $voyage->exists
            ? $voyage->arrets->where('position', '>', 0)->map(fn ($arret): array => [
                'lieu' => $arret->lieu,
                'date_heure' => $arret->date_heure?->timezone('Africa/Casablanca')->format('Y-m-d\TH:i') ?? '',
                'distance_km' => $arret->distance_km,
            ])->values()->all()
            : [];

        if ($arrets === []) {
            $trajet = $voyage->trajet ?? $trajets->first();
            $arrets = [[
                'lieu' => old('destination', $trajet?->destination ?? ''),
                'date_heure' => '',
                'distance_km' => old('distance_km', $trajet?->distance_km ?? ''),
            ]];
        }

        $arretsForm = old('arrets');

        if (! is_array($arretsForm) || $arretsForm === []) {
            $arretsForm = $arrets;
        } else {
            $arretsForm = array_values(array_filter($arretsForm, fn ($arret): bool => is_array($arret)));
        }

        return [
            'voyage' => $voyage,
            'trajets' => $trajets,
            'buses' => Bus::orderBy('immatriculation')->get(),
            'arrets' => $arretsForm === [] ? $arrets : $arretsForm,
        ];
    }

    private function enregistrer(Request $request, Voyage $voyage): void
    {
        $data = $request->validate([
            'bus_id' => ['required', 'integer', 'exists:bus,id'],
            'trajet_id' => ['nullable', 'integer', 'exists:trajets,id'],
            'ville_depart' => ['required_without:trajet_id', 'string', 'max:255'],
            'destination' => ['required_without:trajet_id', 'string', 'max:255', 'different:ville_depart'],
            'distance_km' => ['required_without:trajet_id', 'integer', 'between:1,65535'],
            'date_depart' => ['required', 'date_format:Y-m-d\\TH:i'],
            'prix' => ['required', 'decimal:0,2', 'between:0,999999.99'],
            'statut' => ['required', Rule::in(array_keys(Voyage::STATUTS))],
            'arrets' => ['required', 'array', 'min:1', 'max:20'],
            'arrets.*.lieu' => ['required', 'string', 'max:255'],
            'arrets.*.date_heure' => ['required', 'date_format:Y-m-d\\TH:i'],
            'arrets.*.distance_km' => ['required', 'integer', 'between:1,65535'],
        ], [
            'required' => 'Ce champ est obligatoire.',
            'required_without' => 'Complétez ce champ pour créer le trajet.',
            'exists' => 'Sélectionnez une option existante.',
            'different' => 'La destination doit être différente de la ville de départ.',
            'distance_km.*' => 'Indiquez une distance entière entre 1 et 65 535 km.',
            'date_depart.date_format' => 'Indiquez la date et l’heure du départ.',
            'prix.*' => 'Indiquez un prix positif avec deux décimales au maximum.',
            'statut.in' => 'Sélectionnez un statut valide.',
            'arrets.required' => 'Ajoutez au moins l’arrêt de destination.',
            'arrets.*.date_heure.date_format' => 'Indiquez une date et une heure d’arrêt valides.',
        ]);

        $depart = Carbon::createFromFormat('Y-m-d\TH:i', $data['date_depart'], 'Africa/Casablanca')->utc();
        $trajet = isset($data['trajet_id']) ? Trajet::findOrFail($data['trajet_id']) : null;
        $villeDepart = $trajet?->ville_depart ?? $data['ville_depart'];
        $destination = $trajet?->destination ?? $data['destination'];
        $distanceRoute = (int) ($trajet?->distance_km ?? $data['distance_km']);

        if (! $this->estLieuEssaouira($villeDepart) || ! $this->estLieuEssaouira($destination)) {
            throw ValidationException::withMessages([
                'trajet_id' => 'Les trajets doivent rester dans la ville d’Essaouira.',
            ]);
        }

        $arrets = $this->validerItineraire($data['arrets'], $destination, $distanceRoute, $depart);

        try {
            DB::transaction(function () use ($voyage, $data, $depart, $villeDepart, $destination, $distanceRoute, $arrets) {
                $trajet = isset($data['trajet_id'])
                    ? Trajet::findOrFail($data['trajet_id'])
                    : Trajet::firstOrCreate(
                        ['ville_depart' => $villeDepart, 'destination' => $destination],
                        ['distance_km' => $distanceRoute],
                    );

                if ((int) $trajet->distance_km !== $distanceRoute) {
                    throw ValidationException::withMessages([
                        'distance_km' => 'La distance ne correspond pas au trajet sélectionné.',
                    ]);
                }

                $itineraryChanged = ! $voyage->exists
                    || $this->itineraireModifie($voyage, $data, $trajet, $depart, $arrets);

                if ($voyage->exists && $itineraryChanged && $voyage->reservations()->exists()) {
                    throw ValidationException::withMessages([
                        'arrets' => 'L’itinéraire ne peut plus être modifié après une réservation.',
                    ]);
                }

                $voyage->fill([
                    'bus_id' => $data['bus_id'],
                    'trajet_id' => $trajet->id,
                    'date_depart' => $depart,
                    'prix' => $data['prix'],
                    'statut' => $data['statut'],
                ])->save();

                if ($itineraryChanged) {
                    $voyage->arrets()->delete();
                    $voyage->arrets()->createMany([
                        [
                            'position' => 0,
                            'lieu' => $trajet->ville_depart,
                            'date_heure' => $depart,
                            'distance_km' => 0,
                        ],
                        ...$arrets,
                    ]);
                }
            });
        } catch (UniqueConstraintViolationException $e) {
            throw ValidationException::withMessages(['date_depart' => 'Ce bus a déjà un départ à cette heure.']);
        }
    }

    /**
     * @param  array<int, array{lieu: string, date_heure: string, distance_km: int|string}>  $arrets
     * @return array<int, array{position: int, lieu: string, date_heure: Carbon, distance_km: int}>
     */
    private function validerItineraire(array $arrets, string $destination, int $distanceRoute, Carbon $depart): array
    {
        $previousTime = $depart;
        $previousDistance = 0;
        $itinerary = [];

        foreach ($arrets as $index => $arret) {
            $time = Carbon::createFromFormat('Y-m-d\TH:i', $arret['date_heure'], 'Africa/Casablanca');
            $distance = (int) $arret['distance_km'];

            if (! $this->estLieuEssaouira($arret['lieu'])) {
                throw ValidationException::withMessages([
                    'arrets.'.$index.'.lieu' => 'Chaque arrêt doit se trouver dans la ville d’Essaouira.',
                ]);
            }

            if ($time->lessThanOrEqualTo($previousTime)) {
                throw ValidationException::withMessages([
                    'arrets.'.$index.'.date_heure' => 'Chaque arrêt doit être après le précédent.',
                ]);
            }

            if ($distance <= $previousDistance || $distance > $distanceRoute) {
                throw ValidationException::withMessages([
                    'arrets.'.$index.'.distance_km' => 'La distance cumulée doit augmenter à chaque arrêt.',
                ]);
            }

            $itinerary[] = [
                'position' => count($itinerary) + 1,
                'lieu' => trim($arret['lieu']),
                'date_heure' => $time->utc(),
                'distance_km' => $distance,
            ];
            $previousTime = $time;
            $previousDistance = $distance;
        }

        $lastStop = end($itinerary);

        if (Str::lower($lastStop['lieu']) !== Str::lower(trim($destination))) {
            throw ValidationException::withMessages([
                'arrets' => 'Le dernier arrêt doit être la destination du trajet.',
            ]);
        }

        if ($lastStop['distance_km'] !== $distanceRoute) {
            throw ValidationException::withMessages([
                'arrets.'.(count($arrets) - 1).'.distance_km' => 'La distance cumulée finale doit correspondre à la distance du trajet.',
            ]);
        }

        return $itinerary;
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<int, array{position: int, lieu: string, date_heure: Carbon, distance_km: int}>  $arrets
     */
    private function itineraireModifie(Voyage $voyage, array $data, Trajet $trajet, Carbon $depart, array $arrets): bool
    {
        if (
            (int) $voyage->bus_id !== (int) $data['bus_id']
            || (int) $voyage->trajet_id !== (int) $trajet->id
            || ! $voyage->date_depart->equalTo($depart)
        ) {
            return true;
        }

        $existing = $voyage->arrets()->get();

        if ($existing->count() !== count($arrets) + 1) {
            return true;
        }

        $expected = [
            [
                'lieu' => $trajet->ville_depart,
                'date_heure' => $depart,
                'distance_km' => 0,
            ],
            ...array_map(fn (array $arret): array => [
                'lieu' => $arret['lieu'],
                'date_heure' => $arret['date_heure'],
                'distance_km' => $arret['distance_km'],
            ], $arrets),
        ];

        foreach ($expected as $position => $stop) {
            $existingStop = $existing->firstWhere('position', $position);

            if (
                ! $existingStop
                || Str::lower($existingStop->lieu) !== Str::lower($stop['lieu'])
                || ! $existingStop->date_heure?->equalTo($stop['date_heure'])
                || $existingStop->distance_km !== $stop['distance_km']
            ) {
                return true;
            }
        }

        return false;
    }

    private function isLocalVoyage(Voyage $voyage): bool
    {
        $voyage->loadMissing(['trajet', 'arrets']);

        return $this->estLieuEssaouira($voyage->trajet->ville_depart)
            && $this->estLieuEssaouira($voyage->trajet->destination)
            && ! $voyage->arrets->contains(fn ($arret): bool => ! $this->estLieuEssaouira($arret->lieu));
    }

    private function estLieuEssaouira(string $lieu): bool
    {
        $lieu = mb_strtolower(trim($lieu));

        return $lieu === 'ghazoua' || str_starts_with($lieu, 'essaouira');
    }
}
