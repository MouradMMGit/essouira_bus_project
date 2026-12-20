<?php

namespace App\Http\Controllers;

use App\Models\Bus;
use App\Models\Reservation;
use App\Models\Voyage;
use App\Models\VoyageArret;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class VoyageOrderController extends Controller
{
    public function show(Voyage $voyage): View
    {
        return $this->detail($voyage, Auth::check());
    }

    public function create(Voyage $voyage): View
    {
        return $this->detail($voyage, true);
    }

    public function store(Request $request, Voyage $voyage): RedirectResponse
    {
        $data = $request->validate([
            'depart_arret_id' => ['required', 'integer', 'exists:voyage_arrets,id'],
            'arrivee_arret_id' => ['required', 'integer', 'exists:voyage_arrets,id'],
            'nombre_places' => ['required', 'integer', 'min:1', 'max:65535'],
        ], [
            'nombre_places.max' => 'Le nombre de places demandé est trop élevé.',
        ]);

        $reservation = DB::transaction(function () use ($data, $voyage): Reservation {
            $bus = Bus::query()->lockForUpdate()->findOrFail($voyage->bus_id);
            $voyage = Voyage::query()->lockForUpdate()->findOrFail($voyage->getKey());
            if ((int) $voyage->bus_id !== (int) $bus->id) {
                $bus = Bus::query()->lockForUpdate()->findOrFail($voyage->bus_id);
            }
            $voyage->load(['trajet', 'arrets']);
            $voyage->setRelation('bus', $bus);

            if (! $this->isBookableTomorrow($voyage)) {
                throw ValidationException::withMessages([
                    'voyage' => 'Seuls les voyages programmés pour demain peuvent être réservés.',
                ]);
            }

            $departArret = $voyage->arrets->firstWhere('id', (int) $data['depart_arret_id']);
            $arriveeArret = $voyage->arrets->firstWhere('id', (int) $data['arrivee_arret_id']);

            if (
                ! $departArret
                || ! $arriveeArret
                || $departArret->position >= $arriveeArret->position
            ) {
                throw ValidationException::withMessages([
                    'arrivee_arret_id' => 'Choisissez un arrêt situé après votre arrêt de départ.',
                ]);
            }

            $placesDisponibles = $voyage->placesDisponibles($departArret, $arriveeArret);
            $nombrePlaces = (int) $data['nombre_places'];

            if ($nombrePlaces > $placesDisponibles) {
                throw ValidationException::withMessages([
                    'nombre_places' => 'Il ne reste que '.$placesDisponibles.' place(s) sur cette portion du trajet.',
                ]);
            }

            return Reservation::create([
                'user_id' => Auth::id(),
                'voyage_id' => $voyage->id,
                'depart_arret_id' => $departArret->id,
                'arrivee_arret_id' => $arriveeArret->id,
                'reference' => (string) Str::uuid(),
                'nombre_places' => $nombrePlaces,
                'montant_total' => number_format((float) $voyage->prix * $nombrePlaces, 2, '.', ''),
                'statut' => 'en_attente',
            ]);
        });

        return redirect()
            ->route('reservations.show', $reservation)
            ->with('success', 'Votre demande de réservation a été enregistrée.');
    }

    public function reservation(Reservation $reservation): View
    {
        abort_unless($reservation->user_id === Auth::id(), 403);

        $reservation->load([
            'voyage.bus',
            'voyage.trajet',
            'departArret',
            'arriveeArret',
        ]);

        return view('reservations.show', compact('reservation'));
    }

    public function cancel(Reservation $reservation): RedirectResponse
    {
        DB::transaction(function () use ($reservation): void {
            Voyage::query()->lockForUpdate()->findOrFail($reservation->voyage_id);
            $reservation = Reservation::query()->lockForUpdate()->findOrFail($reservation->id);

            abort_unless($reservation->user_id === Auth::id(), 403);

            if ($reservation->statut !== 'en_attente') {
                throw ValidationException::withMessages([
                    'reservation' => 'Seules les réservations en attente peuvent être annulées ici.',
                ]);
            }

            $reservation->update(['statut' => 'annulee']);
        });

        return redirect()
            ->route('voyages.disponibles')
            ->with('success', 'La réservation a été annulée et les places sont de nouveau disponibles.');
    }

    private function detail(Voyage $voyage, bool $reserver): View
    {
        $voyage->load(['bus', 'trajet', 'arrets']);

        abort_unless($this->isBookableTomorrow($voyage), 404);

        $journee = $voyage->date_depart->copy()->timezone('Africa/Casablanca')->startOfDay();
        $voyagesDuJour = $voyage->bus->voyages()
            ->where('statut', 'programme')
            ->where('date_depart', '>=', $journee->copy()->utc())
            ->where('date_depart', '<', $journee->copy()->addDay()->utc())
            ->whereHas('arrets', fn (Builder $query) => $query->whereNotNull('date_heure'))
            ->whereDoesntHave('arrets', fn (Builder $query) => $query->whereNull('date_heure'))
            ->with('arrets')
            ->orderBy('date_depart')
            ->get();
        $maintenant = Carbon::now('UTC');
        $prochainArretId = $voyagesDuJour
            ->flatMap(fn (Voyage $voyageDuJour) => $voyageDuJour->arrets)
            ->first(fn (VoyageArret $arret): bool => $arret->date_heure?->greaterThanOrEqualTo($maintenant) ?? false)
            ?->id;

        return view('voyages.show', compact('voyage', 'reserver', 'voyagesDuJour', 'prochainArretId'));
    }

    private function isBookableTomorrow(Voyage $voyage): bool
    {
        if (
            $voyage->statut !== 'programme'
            || $voyage->arrets->count() < 2
            || ! str_starts_with(mb_strtolower($voyage->trajet->ville_depart), 'essaouira')
            || ! str_starts_with(mb_strtolower($voyage->trajet->destination), 'essaouira')
            || $voyage->arrets->contains(fn (VoyageArret $arret): bool => ! $this->isLocalStop($arret->lieu))
        ) {
            return false;
        }

        if ($voyage->arrets->contains(fn (VoyageArret $arret): bool => $arret->date_heure === null)) {
            return false;
        }

        $debut = Carbon::tomorrow('Africa/Casablanca')->startOfDay()->utc();

        return $voyage->date_depart->greaterThanOrEqualTo($debut)
            && $voyage->date_depart->lessThan($debut->copy()->addDay());
    }

    private function isLocalStop(string $stop): bool
    {
        $stop = mb_strtolower(trim($stop));

        return $stop === 'ghazoua' || str_starts_with($stop, 'essaouira');
    }
}
