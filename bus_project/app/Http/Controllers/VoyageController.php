<?php

namespace App\Http\Controllers;

use App\Models\Bus;
use App\Models\Trajet;
use App\Models\Voyage;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class VoyageController extends Controller
{
    public function index()
    {
        $voyages = Voyage::with(['trajet', 'bus'])->orderBy('date_depart')->get();

        return view('admin.voyages.index', compact('voyages'));
    }

    public function create()
    {
        return view('admin.voyages.create', $this->formData(new Voyage()));
    }

    public function store(Request $request)
    {
        $voyage = new Voyage();
        $this->enregistrer($request, $voyage);

        return redirect()->route('voyages.show', $voyage)->with('success', 'Voyage ajouté.');
    }

    public function show(Voyage $voyage)
    {
        return view('admin.voyages.show', compact('voyage'));
    }

    public function edit(Voyage $voyage)
    {
        return view('admin.voyages.edit', $this->formData($voyage));
    }

    public function update(Request $request, Voyage $voyage)
    {
        $this->enregistrer($request, $voyage);

        return redirect()->route('voyages.show', $voyage)->with('success', 'Voyage modifié.');
    }

    private function formData(Voyage $voyage): array
    {
        return [
            'voyage' => $voyage,
            'trajets' => Trajet::orderBy('ville_depart')->orderBy('destination')->get(),
            'buses' => Bus::orderBy('immatriculation')->get(),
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
        ], [
            'required' => 'Ce champ est obligatoire.',
            'required_without' => 'Complétez ce champ pour créer le trajet.',
            'exists' => 'Sélectionnez une option existante.',
            'different' => 'La destination doit être différente de la ville de départ.',
            'distance_km.*' => 'Indiquez une distance entière entre 1 et 65 535 km.',
            'date_depart.date_format' => 'Indiquez la date et l’heure du départ.',
            'prix.*' => 'Indiquez un prix positif avec deux décimales au maximum.',
            'statut.in' => 'Sélectionnez un statut valide.',
        ]);

        // Saisie en heure marocaine, stockage en UTC comme pour la recherche publique.
        $depart = Carbon::parse($data['date_depart'], 'Africa/Casablanca')->utc();

        try {
            DB::transaction(function () use ($voyage, $data, $depart) {
                if ($voyage->exists && $voyage->bus_id != $data['bus_id']) {
                    $placesReservees = $voyage->reservationsActives()->sum('nombre_places');
                    if (Bus::findOrFail($data['bus_id'])->capacite < $placesReservees) {
                        throw ValidationException::withMessages(['bus_id' => 'Ce bus a moins de places que de passagers réservés.']);
                    }
                }

                // Un même trajet peut servir à plusieurs voyages.
                $trajetId = $data['trajet_id'] ?? Trajet::firstOrCreate([
                    'ville_depart' => $data['ville_depart'],
                    'destination' => $data['destination'],
                ], ['distance_km' => $data['distance_km']])->id;

                $voyage->fill([
                    'bus_id' => $data['bus_id'],
                    'trajet_id' => $trajetId,
                    'date_depart' => $depart,
                    'prix' => $data['prix'],
                    'statut' => $data['statut'],
                ])->save();
            });
        } catch (UniqueConstraintViolationException $e) {
            throw ValidationException::withMessages(['date_depart' => 'Ce bus a déjà un départ à cette heure.']);
        }
    }
}
