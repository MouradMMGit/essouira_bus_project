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
        return ['expires_at' => 'datetime', 'last_tap' => 'datetime', 'renew' => 'boolean'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function entries(): HasMany
    {
        return $this->hasMany(TransitEntry::class, 'account_id');
    }

    public function active(): bool
    {
        return $this->expires_at?->isFuture() ?? false;
    }
}
