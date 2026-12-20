<?php

namespace App\Http\Controllers;

use App\Models\Bus;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class BusController extends Controller
{
    public function index(): View
    {
        $buses = Bus::withCount('voyages')->orderBy('immatriculation')->get();

        return view('admin.buses.index', compact('buses'));
    }

    public function create(): View
    {
        return view('admin.buses.create');
    }

    public function store(Request $request): RedirectResponse
    {
        Bus::create($this->validateBus($request));

        return redirect()->route('admin.buses.index')->with('success', 'Bus ajouté.');
    }

    public function edit(Bus $bus): View
    {
        return view('admin.buses.edit', compact('bus'));
    }

    public function update(Request $request, Bus $bus): RedirectResponse
    {
        DB::transaction(function () use ($request, $bus): void {
            $bus = Bus::query()->lockForUpdate()->findOrFail($bus->id);
            $bus->update($this->validateBus($request, $bus));
        });

        return redirect()->route('admin.buses.index')->with('success', 'Bus modifié.');
    }

    private function validateBus(Request $request, ?Bus $bus = null): array
    {
        $immatriculation = Rule::unique('bus', 'immatriculation');

        if ($bus) {
            $immatriculation->ignore($bus->id);
        }

        $data = $request->validate([
            'immatriculation' => ['required', 'string', 'max:50', $immatriculation],
            'capacite' => ['required', 'integer', 'between:1,65535'],
            'categorie' => ['required', 'string', 'max:100'],
        ], [
            'immatriculation.unique' => 'Cette immatriculation est déjà utilisée.',
            'capacite.between' => 'La capacité doit être comprise entre 1 et 65 535 places.',
        ]);

        if ($bus && (int) $data['capacite'] < $bus->capacite) {
            $bus->voyages()->with(['bus', 'arrets'])->get()->each(function ($voyage) use ($data, $bus): void {
                $placesOccupees = $bus->capacite - $voyage->placesDisponibles();

                if ((int) $data['capacite'] < $placesOccupees) {
                    throw ValidationException::withMessages([
                        'capacite' => 'La capacité ne peut pas être inférieure aux places déjà réservées.',
                    ]);
                }
            });
        }

        return $data;
    }
}
