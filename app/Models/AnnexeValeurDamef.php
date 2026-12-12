<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AnnexeValeurDamef extends Model
{
    protected $table = 'annexes_valeurs_damef';

    protected $fillable = [
        'ligne_id',
        'colonne_id',
        'valeur_texte',
        'valeur_nombre',
    ];

    protected $casts = [
        'valeur_nombre' => 'decimal:3',
    ];

    public function ligne(): BelongsTo
    {
        return $this->belongsTo(AnnexeLigneDamef::class, 'ligne_id');
    }

    public function colonne(): BelongsTo
    {
        return $this->belongsTo(AnnexeColonneDamef::class, 'colonne_id');
    }
}
