<?php

namespace App\Models;

use App\Notifications\ResetPasswordNotification;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new ResetPasswordNotification($token));
    }

    protected $fillable = [
        'name',
        'email',
        'password',
        'must_change_password',
        'role',
        'active', // Ajout de la gestion du statut actif
        'poste_id',
        'peut_saisir_pcs',
        'peut_valider_pcs',
        'peut_saisir_damef',
        'peut_publier_damef',
        'peut_parametrer_damef',
        'peut_voir_damef',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'must_change_password' => 'boolean',
        'peut_saisir_pcs' => 'boolean',
        'peut_valider_pcs' => 'boolean',
        'peut_saisir_damef' => 'boolean',
        'peut_publier_damef' => 'boolean',
        'peut_parametrer_damef' => 'boolean',
        'peut_voir_damef' => 'boolean',
    ];

    public function peutSaisirDamef(): bool
    {
        return $this->hasAnyRole(['admin', 'damef']) || (bool) $this->peut_saisir_damef;
    }

    public function peutPublierDamef(): bool
    {
        return $this->hasAnyRole(['admin', 'damef']) || (bool) $this->peut_publier_damef;
    }

    public function peutParametrerDamef(): bool
    {
        return $this->hasRole('admin') || (bool) $this->peut_parametrer_damef;
    }

    public function peutVoirDamef(): bool
    {
        return $this->hasAnyRole(['admin', 'direction', 'damef'])
            || (bool) $this->peut_voir_damef
            || $this->peutSaisirDamef()
            || $this->peutPublierDamef()
            || $this->peutParametrerDamef();
    }

    public function isRoleDamef(): bool
    {
        return $this->hasRole('damef');
    }

    public function isDirection(): bool
    {
        return $this->hasRole('direction');
    }

    // Mutateur : normalise le rôle en minuscule, sans espaces, à la sauvegarde
    public function setRoleAttribute($value)
    {
        $this->attributes['role'] = $value === null ? null : strtolower(trim((string) $value));
    }

    // Vérifier si l'utilisateur est admin
    public function isAdmin()
    {
        return strtolower((string) $this->role) === 'admin';
    }

    // Vérifier si l'utilisateur est superviseur
    public function isSuperviseur()
    {
        return strtolower((string) $this->role) === 'superviseur';
    }

    // Vérifier si l'utilisateur est actif
    public function isActive()
    {
        return $this->active;
    }

    // Rôle normalisé (minuscule, sans espaces)
    public function getNormalizedRoleAttribute()
    {
        return strtolower(trim((string) $this->role));
    }

    // Vérifier si l'utilisateur a un rôle spécifique
    public function hasRole($role)
    {
        return $this->normalized_role === strtolower(trim((string) $role));
    }

    public function hasAnyRole(array $roles)
    {
        $normalizedRoles = array_map(fn ($r) => strtolower(trim((string) $r)), $roles);

        return in_array($this->normalized_role, $normalizedRoles, true);
    }

    public function poste()
    {
        return $this->belongsTo(Poste::class);
    }

    public function isTresorier()
    {
        return $this->hasRole('tresorier');
    }

    /**
     * Trésorier rattaché à une Recette-Perception (menu FNL uniquement).
     */
    public function isRecettePerception(): bool
    {
        $this->loadMissing('poste');

        return $this->hasRole('tresorier')
            && $this->poste
            && $this->poste->isRp();
    }

    /**
     * Trésorier d'un poste supérieur (menu TR complet).
     */
    public function isTresorierPosteSuperieur(): bool
    {
        $this->loadMissing('poste');

        return $this->hasRole('tresorier')
            && $this->poste
            && $this->poste->isSuperieur();
    }

    /* public function notifications()
    {
        return $this->hasMany(Notification::class);
    } */
}
