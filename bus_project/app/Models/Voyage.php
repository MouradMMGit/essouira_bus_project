<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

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

    /** Les réservations en attente occupent aussi des places. */
    public function reservationsActives(): HasMany
    {
        return $this->reservations()->whereIn('statut', ['en_attente', 'confirmee']);
    }

    public function placesDisponibles(): int
    {
        $occupees = array_key_exists('places_occupees', $this->getAttributes())
            ? (int) $this->places_occupees
            : $this->reservationsActives()->sum('nombre_places');

        return max(0, $this->bus->capacite - $occupees);
    }

    /** Une seule requête de liste charge aussi le nombre de places occupées par départ. */
    public static function prochains(): Builder
    {
        return static::with(['trajet', 'bus'])
            ->withSum('reservationsActives as places_occupees', 'nombre_places')
            ->where('statut', 'programme')
            ->where('date_depart', '>', now())
            ->orderBy('date_depart')->orderBy('id');
    }
}
