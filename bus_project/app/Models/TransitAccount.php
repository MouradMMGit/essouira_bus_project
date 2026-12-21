<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TransitAccount extends Model
{
    protected $fillable = ['user_id', 'uid', 'bank'];

    protected function casts(): array
    {
        return ['last_tap' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function entries(): HasMany
    {
        return $this->hasMany(TransitEntry::class, 'account_id');
    }
}
