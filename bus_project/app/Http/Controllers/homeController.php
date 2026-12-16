<?php

namespace App\Http\Controllers;

use App\Models\Trajet;
use App\Models\Voyage;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class homeController extends Controller
{
    public function index()
    {
        $trajets = Trajet::orderBy('ville_depart')->orderBy('destination')->get();

        return view('home', compact('trajets'));
    }

    public function voyagesDisponibles(Request $request)
    {
        $filtres = $request->validate([
            'trajet_id' => ['nullable', 'integer'],
            'ville_depart' => ['nullable', 'string', 'max:255'],
            'destination' => ['nullable', 'string', 'max:255'],
            'date_depart' => ['nullable', 'date_format:Y-m-d'],
        ], [
            'trajet_id.integer' => 'Sélectionnez un trajet dans la liste.',
            'date_depart.date_format' => 'Choisissez une date de départ valide.',
        ]);

        $query = Voyage::prochains();

        if ($request->filled('trajet_id')) {
            $trajet = Trajet::find($filtres['trajet_id']);
            if (!$trajet) {
                return redirect('/#reservation')->withErrors(['trajet_id' => 'Ce trajet n’est plus disponible.']);
            }

            $query->where('trajet_id', $trajet->id);
            $filtres['ville_depart'] = $trajet->ville_depart;
            $filtres['destination'] = $trajet->destination;
        } else {
            // Les anciens liens de recherche utilisent encore les noms des villes.
            foreach (['ville_depart', 'destination'] as $ville) {
                if ($request->filled($ville)) {
                    $query->whereRelation('trajet', $ville, 'like', '%'.$filtres[$ville].'%');
                }
            }
        }

        // La date choisie correspond à une journée au Maroc, les heures en base sont en UTC.
        if ($request->filled('date_depart')) {
            $jour = Carbon::parse($filtres['date_depart'], 'Africa/Casablanca');
            $query->where('date_depart', '>=', $jour->copy()->utc())
                ->where('date_depart', '<', $jour->addDay()->utc());
        }

        $voyages = $query->get()->filter(fn (Voyage $voyage) => $voyage->placesDisponibles() > 0);

        return view('voyages.disponibles', compact('voyages', 'filtres'));
    }
}
