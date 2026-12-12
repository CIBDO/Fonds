<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class ParametreDamef extends Model
{
    protected $table = 'parametres_damef';

    protected $fillable = ['cle', 'valeur'];

    public static function getValeur(string $cle, ?string $defaut = null): ?string
    {
        $all = Cache::remember('parametres_damef', 60, function () {
            return self::query()->pluck('valeur', 'cle')->toArray();
        });

        return $all[$cle] ?? $defaut;
    }

    public static function setValeur(string $cle, ?string $valeur): void
    {
        self::updateOrCreate(['cle' => $cle], ['valeur' => $valeur]);
        Cache::forget('parametres_damef');
    }

    protected static function booted(): void
    {
        static::saved(fn () => Cache::forget('parametres_damef'));
        static::deleted(fn () => Cache::forget('parametres_damef'));
    }
}
