<?php

namespace App\Http\Controllers\DAMEF\Concerns;

use App\Models\User;
use Illuminate\Support\Facades\Auth;

trait AuthorizesDamef
{
    protected function userDamef(): User
    {
        /** @var User $user */
        $user = Auth::user();
        return $user;
    }

    protected function assertVoir(): void
    {
        if (!$this->userDamef()->peutVoirDamef()) {
            abort(403, 'Accès DAMEF non autorisé.');
        }
    }

    protected function assertSaisir(): void
    {
        if (!$this->userDamef()->peutSaisirDamef()) {
            abort(403, 'Vous ne pouvez pas saisir une situation DAMEF.');
        }
    }

    protected function assertPublier(): void
    {
        if (!$this->userDamef()->peutPublierDamef()) {
            abort(403, 'Vous ne pouvez pas publier une situation DAMEF.');
        }
    }

    protected function assertParametrer(): void
    {
        if (!$this->userDamef()->peutParametrerDamef()) {
            abort(403, 'Vous ne pouvez pas paramétrer le module DAMEF.');
        }
    }
}
