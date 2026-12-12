<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AnnexeColonneDamef extends Model
{
    protected $table = 'annexes_colonnes_damef';

    protected $fillable = [
        'annexe_type_id',
        'code',
        'libelle',
        'type_donnee',
        'formule',
        'ordre',
    ];

    protected $casts = [
        'ordre' => 'integer',
    ];

    public function type(): BelongsTo
    {
        return $this->belongsTo(AnnexeTypeDamef::class, 'annexe_type_id');
    }
}
