<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ValeurDamef extends Model
{
    protected $table = 'valeurs_damef';

    protected $fillable = [
        'situation_id',
        'rubrique_id',
        'montant',
        'observation',
    ];

    protected $casts = [
        'montant' => 'decimal:3',
    ];

    public function situation(): BelongsTo
    {
        return $this->belongsTo(SituationDamef::class, 'situation_id');
    }

    public function rubrique(): BelongsTo
    {
        return $this->belongsTo(RubriqueDamef::class, 'rubrique_id');
    }
}
