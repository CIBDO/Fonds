<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KpiDamef extends Model
{
    protected $table = 'kpi_damef';

    protected $fillable = [
        'rubrique_id',
        'libelle',
        'icone',
        'couleur',
        'ordre',
        'actif',
    ];

    protected $casts = [
        'actif' => 'boolean',
        'ordre' => 'integer',
    ];

    public function rubrique(): BelongsTo
    {
        return $this->belongsTo(RubriqueDamef::class, 'rubrique_id');
    }

    public function scopeActifs($query)
    {
        return $query->where('actif', true)->orderBy('ordre');
    }
}
