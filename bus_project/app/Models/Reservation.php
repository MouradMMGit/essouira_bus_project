<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Reservation extends Model
{
    protected $fillable = [
        'user_id',
        'voyage_id',
        'depart_arret_id',
        'arrivee_arret_id',
        'reference',
        'nombre_places',
        'montant_total',
        'statut',
    ];

    public const STATUTS = ['en_attente' => 'En attente', 'confirmee' => 'Confirmée', 'annulee' => 'Annulée'];

    public function voyage(): BelongsTo
    {
        return $this->belongsTo(Voyage::class);
    }

    public function departArret(): BelongsTo
    {
        return $this->belongsTo(VoyageArret::class, 'depart_arret_id');
    }

    public function arriveeArret(): BelongsTo
    {
        return $this->belongsTo(VoyageArret::class, 'arrivee_arret_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Une réservation confirmée possède un paiement de démonstration et un billet de groupe. */
    public function paiement(): HasOne
    {
        return $this->hasOne(Paiement::class);
    }

    public function billet(): HasOne
    {
        return $this->hasOne(Billet::class);
    }
}
