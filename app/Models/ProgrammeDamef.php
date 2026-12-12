<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProgrammeDamef extends Model
{
    protected $table = 'programmes_damef';

    protected $fillable = [
        'code',
        'libelle',
        'couleur',
        'ordre',
        'actif',
    ];

    protected $casts = [
        'actif' => 'boolean',
        'ordre' => 'integer',
    ];

    public function situations(): HasMany
    {
        return $this->hasMany(SituationDamef::class, 'programme_id');
    }

    public function scopeActifs($query)
    {
        return $query->where('actif', true)->orderBy('ordre');
    }
}
