<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Bus extends Model
{
    protected $table = 'bus';

    protected $fillable = ['immatriculation', 'capacite', 'categorie'];

    public function voyages(): HasMany
    {
        return $this->hasMany(Voyage::class);
    }
}
