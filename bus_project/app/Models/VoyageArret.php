<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class VoyageArret extends Model
{
    protected $fillable = ['voyage_id', 'position', 'lieu', 'date_heure', 'distance_km'];

    protected function casts(): array
    {
        return [
            'position' => 'integer',
            'date_heure' => 'datetime',
            'distance_km' => 'integer',
        ];
    }

    public function voyage(): BelongsTo
    {
        return $this->belongsTo(Voyage::class);
    }

    public function reservationsDepart(): HasMany
    {
        return $this->hasMany(Reservation::class, 'depart_arret_id');
    }

    public function reservationsArrivee(): HasMany
    {
        return $this->hasMany(Reservation::class, 'arrivee_arret_id');
    }
}
