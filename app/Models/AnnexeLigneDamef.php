<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AnnexeLigneDamef extends Model
{
    protected $table = 'annexes_lignes_damef';

    protected $fillable = [
        'situation_id',
        'annexe_type_id',
        'catalogue_id',
        'libelle_libre',
        'ordre',
    ];

    protected $casts = [
        'ordre' => 'integer',
    ];

    public function situation(): BelongsTo
    {
        return $this->belongsTo(SituationDamef::class, 'situation_id');
    }

    public function type(): BelongsTo
    {
        return $this->belongsTo(AnnexeTypeDamef::class, 'annexe_type_id');
    }

    public function catalogue(): BelongsTo
    {
        return $this->belongsTo(AnnexeCatalogueDamef::class, 'catalogue_id');
    }

    public function valeurs(): HasMany
    {
        return $this->hasMany(AnnexeValeurDamef::class, 'ligne_id');
    }

    public function libelleAffiche(): string
    {
        if ($this->catalogue) {
            return $this->catalogue->libelle;
        }

        return (string) ($this->libelle_libre ?? '');
    }
}
