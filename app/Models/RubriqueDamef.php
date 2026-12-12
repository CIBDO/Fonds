<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class RubriqueDamef extends Model
{
    protected $table = 'rubriques_damef';

    protected $fillable = [
        'code',
        'libelle',
        'parent_id',
        'ordre',
        'actif',
        'type_ligne',
        'formule',
        'style',
        'saisie_autorisee',
        'afficher_dans_etat',
        'afficher_dans_dashboard',
        'ajout_enfants_autorise',
    ];

    protected $casts = [
        'actif' => 'boolean',
        'ordre' => 'integer',
        'saisie_autorisee' => 'boolean',
        'afficher_dans_etat' => 'boolean',
        'afficher_dans_dashboard' => 'boolean',
        'ajout_enfants_autorise' => 'boolean',
    ];

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function enfants(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('ordre');
    }

    public function enfantsActifs(): HasMany
    {
        return $this->enfants()->where('actif', true);
    }

    public function scopeActives($query)
    {
        return $query->where('actif', true)->orderBy('ordre');
    }

    public function scopeRacines($query)
    {
        return $query->whereNull('parent_id');
    }

    public function estSaisissable(): bool
    {
        return $this->type_ligne === 'saisie' && $this->saisie_autorisee;
    }

    public static function genererCode(string $libelle, ?int $parentId = null): string
    {
        $base = Str::upper(Str::slug($libelle, '_'));
        $base = substr(preg_replace('/[^A-Z0-9_]/', '', $base) ?: 'LIGNE', 0, 40);
        if ($parentId) {
            $parent = self::find($parentId);
            if ($parent) {
                $base = $parent->code . '_' . $base;
            }
        }
        $code = substr($base, 0, 70);
        $i = 1;
        $candidate = $code;
        while (self::where('code', $candidate)->exists()) {
            $candidate = substr($code, 0, 65) . '_' . $i;
            $i++;
        }

        return $candidate;
    }
}
