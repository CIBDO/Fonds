<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AnnexeCatalogueDamef extends Model
{
    protected $table = 'annexes_catalogue_damef';

    protected $fillable = [
        'annexe_type_id',
        'code',
        'libelle',
        'ordre',
        'actif',
    ];

    protected $casts = [
        'actif' => 'boolean',
        'ordre' => 'integer',
    ];

    public function type(): BelongsTo
    {
        return $this->belongsTo(AnnexeTypeDamef::class, 'annexe_type_id');
    }
}
