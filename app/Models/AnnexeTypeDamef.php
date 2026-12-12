<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AnnexeTypeDamef extends Model
{
    protected $table = 'annexes_types_damef';

    protected $fillable = [
        'code',
        'libelle',
        'mode',
        'ordre',
        'actif',
    ];

    protected $casts = [
        'actif' => 'boolean',
        'ordre' => 'integer',
    ];

    public function colonnes(): HasMany
    {
        return $this->hasMany(AnnexeColonneDamef::class, 'annexe_type_id')->orderBy('ordre');
    }

    public function catalogue(): HasMany
    {
        return $this->hasMany(AnnexeCatalogueDamef::class, 'annexe_type_id')->orderBy('ordre');
    }

    public function scopeActifs($query)
    {
        return $query->where('actif', true)->orderBy('ordre');
    }
}
