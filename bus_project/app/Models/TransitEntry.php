<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TransitEntry extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['reference', 'kind', 'bank_delta', 'card_delta', 'bank_after', 'card_after'];

    public const LABELS = [
        'booking_bank' => 'Billet · banque',
        'booking_card' => 'Billet · carte',
        'booking_student' => 'Billet · forfait étudiant',
        'credit' => 'Recharge',
        'pass' => 'Forfait étudiant',
        'renewal' => 'Renouvellement',
        'ride' => 'Trajet payé',
        'included' => 'Trajet inclus',
        'failed' => 'Renouvellement refusé',
        'cancel' => 'Renouvellement désactivé',
        'link' => 'Carte associée',
    ];

    public function account(): BelongsTo
    {
        return $this->belongsTo(TransitAccount::class, 'account_id');
    }
}
