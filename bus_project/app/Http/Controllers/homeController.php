<?php

namespace App\Http\Controllers;

use App\Models\Voyage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class homeController extends Controller
{
    public function index(Request $request): View
    {
        $filtres = $request->validate([
            'lieu' => ['nullable', 'string', 'max:255'],
        ], [
            'lieu.max' => 'Le lieu recherché ne peut pas dépasser 255 caractères.',
        ]);
        $lieu = trim($filtres['lieu'] ?? '');
        $voyages = $this->paginateDistinctBusVoyages($this->voyagesLocaux($lieu))
            ->withQueryString();
        $filtres['lieu'] = $lieu;
        $nextRefreshAt = $this->nextDailyRefreshAt();

        return view('home', compact('lieu', 'voyages', 'filtres', 'nextRefreshAt'));
    }

    public function voyagesDisponibles(Request $request): View
    {
        $filtres = $request->validate([
            'lieu' => ['nullable', 'string', 'max:255'],
        ], [
            'lieu.max' => 'Le lieu recherché ne peut pas dépasser 255 caractères.',
        ]);

        $lieu = trim($filtres['lieu'] ?? '');
        $voyages = $this->paginateDistinctBusVoyages($this->voyagesLocaux($lieu))
            ->withQueryString();
        $filtres['lieu'] = $lieu;

        return view('voyages.disponibles', [
            'voyages' => $voyages,
            'filtres' => $filtres,
            'nextRefreshAt' => $this->nextDailyRefreshAt(),
        ]);
    }

    private function nextDailyRefreshAt(): int
    {
        return Carbon::tomorrow('Africa/Casablanca')
            ->startOfDay()
            ->addMinutes(6)
            ->utc()
            ->getTimestampMs();
    }

    private function paginateDistinctBusVoyages(Builder $query): LengthAwarePaginator
    {
        $matchingVoyages = $query->get()->unique('bus_id')->values();
        $perPage = 10;
        $currentPage = LengthAwarePaginator::resolveCurrentPage();

        return new LengthAwarePaginator(
            $matchingVoyages->forPage($currentPage, $perPage)->values(),
            $matchingVoyages->count(),
            $perPage,
            $currentPage,
            ['path' => LengthAwarePaginator::resolveCurrentPath()],
        );
    }

    private function voyagesLocaux(string $lieu): Builder
    {
        $query = Voyage::pourDemain()
            ->whereHas('trajet', fn (Builder $query) => $query
                ->where('ville_depart', 'like', 'Essaouira%')
                ->where('destination', 'like', 'Essaouira%'))
            ->whereHas('arrets')
            ->whereDoesntHave('arrets', fn (Builder $query) => $query
                ->whereNull('date_heure'))
            ->whereDoesntHave('arrets', fn (Builder $query) => $query
                ->where('lieu', 'not like', 'Essaouira%')
                ->where('lieu', '<>', 'Ghazoua'));

        if ($lieu !== '') {
            $query->where(function (Builder $query) use ($lieu): void {
                $query->whereHas('arrets', fn (Builder $query) => $query->where('lieu', 'like', '%'.$lieu.'%'))
                    ->orWhereHas('trajet', fn (Builder $query) => $query
                        ->where('ville_depart', 'like', '%'.$lieu.'%')
                        ->orWhere('destination', 'like', '%'.$lieu.'%'))
                    ->orWhereHas('bus', fn (Builder $query) => $query
                        ->where('immatriculation', 'like', '%'.$lieu.'%'));
            });
        }

        return $query;
    }
}
