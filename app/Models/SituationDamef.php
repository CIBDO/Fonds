<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SituationDamef extends Model
{
    protected $table = 'situations_damef';

    protected $fillable = [
        'programme_id',
        'date_situation',
        'annee',
        'mois',
        'statut',
        'saisi_par',
        'publie_par',
        'publie_at',
        'observation_generale',
    ];

    protected $casts = [
        'date_situation' => 'date',
        'publie_at' => 'datetime',
        'annee' => 'integer',
        'mois' => 'integer',
    ];

    public function programme(): BelongsTo
    {
        return $this->belongsTo(ProgrammeDamef::class, 'programme_id');
    }

    public function saisiPar(): BelongsTo
    {
        return $this->belongsTo(User::class, 'saisi_par');
    }

    public function publiePar(): BelongsTo
    {
        return $this->belongsTo(User::class, 'publie_par');
    }

    public function valeurs(): HasMany
    {
        return $this->hasMany(ValeurDamef::class, 'situation_id');
    }

    public function annexesLignes(): HasMany
    {
        return $this->hasMany(AnnexeLigneDamef::class, 'situation_id')->orderBy('ordre');
    }

    public function estPubliee(): bool
    {
        return $this->statut === 'publie';
    }

    public function estBrouillon(): bool
    {
        return $this->statut === 'brouillon';
    }

    public static function moisList(): array
    {
        return [
            1 => 'Janvier', 2 => 'Février', 3 => 'Mars', 4 => 'Avril',
            5 => 'Mai', 6 => 'Juin', 7 => 'Juillet', 8 => 'Août',
            9 => 'Septembre', 10 => 'Octobre', 11 => 'Novembre', 12 => 'Décembre',
        ];
    }
}
