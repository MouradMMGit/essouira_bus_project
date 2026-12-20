<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class Voyage extends Model
{
    public const STATUTS = ['programme' => 'Programmé', 'annule' => 'Annulé', 'termine' => 'Terminé'];

    protected $fillable = ['bus_id', 'trajet_id', 'date_depart', 'prix', 'statut'];

    protected function casts(): array
    {
        return ['date_depart' => 'datetime', 'prix' => 'decimal:2'];
    }

    public function bus(): BelongsTo
    {
        return $this->belongsTo(Bus::class);
    }

    public function trajet(): BelongsTo
    {
        return $this->belongsTo(Trajet::class);
    }

    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class);
    }

    public function arrets(): HasMany
    {
        return $this->hasMany(VoyageArret::class)->orderBy('position');
    }

    /** Les réservations en attente occupent aussi des places. */
    public function reservationsActives(): HasMany
    {
        return $this->reservations()->whereIn('statut', ['en_attente', 'confirmee']);
    }

    public function placesDisponibles(?VoyageArret $departArret = null, ?VoyageArret $arriveeArret = null): int
    {
        $arrets = $this->relationLoaded('arrets') ? $this->arrets : $this->arrets()->get();
        $departArret ??= $arrets->first();
        $arriveeArret ??= $arrets->last();

        if (
            ! $departArret
            || ! $arriveeArret
            || $departArret->voyage_id !== $this->id
            || $arriveeArret->voyage_id !== $this->id
            || $departArret->position >= $arriveeArret->position
        ) {
            return 0;
        }

        $reservations = $this->reservationsActives()
            ->with(['departArret', 'arriveeArret'])
            ->get();
        $placesOccupeesMaximum = 0;

        for ($position = $departArret->position; $position < $arriveeArret->position; $position++) {
            $placesOccupees = $reservations
                ->filter(function (Reservation $reservation) use ($position): bool {
                    return $reservation->departArret
                        && $reservation->arriveeArret
                        && $reservation->departArret->position <= $position
                        && $reservation->arriveeArret->position > $position;
                })
                ->sum('nombre_places');

            $placesOccupeesMaximum = max($placesOccupeesMaximum, (int) $placesOccupees);
        }

        return max(0, $this->bus->capacite - $placesOccupeesMaximum);
    }

    public static function pourDemain(): Builder
    {
        $debut = Carbon::tomorrow('Africa/Casablanca')->startOfDay()->utc();
        $fin = $debut->copy()->addDay();

        return static::with(['trajet', 'bus'])
            ->with('arrets')
            ->where('statut', 'programme')
            ->where('date_depart', '>=', $debut)
            ->where('date_depart', '<', $fin)
            ->orderBy('date_depart')->orderBy('id');
    }
}
