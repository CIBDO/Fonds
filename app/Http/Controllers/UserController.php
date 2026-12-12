<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Notifications\IdentifiantsConnexion;
use Illuminate\Console\View\Components\Alert;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use App\Models\Poste;

class UserController extends Controller
{
    private function authorizeRole(array $roles)
    {
        if (! Auth::check() || ! Auth::user()->hasAnyRole($roles)) {
            abort(403, '🚫 Accès refusé ! Vous n\'avez pas les permissions nécessaires pour accéder à cette page. Si vous pensez qu\'il s\'agit d\'une erreur, veuillez contacter votre administrateur.');
        }
    }

    public function index(Request $request)
    {
        $this->authorizeRole(['admin','tresorier']);
        $name = $request->input('name');
        $email = $request->input('email');
        $nom = $request->input('nom');
        $role = $request->input('role');
        $status = $request->input('status');

        $users = User::query()
            ->when($name, fn ($query) => $query->where('name', 'like', '%'.$name.'%'))
            ->when($email, fn ($query) => $query->where('email', 'like', '%'.$email.'%'))
            ->when($nom, function ($query) use ($nom) {
                $query->whereHas('poste', fn ($q) => $q->where('nom', 'like', '%'.$nom.'%'));
            })
            ->when($role, fn ($query) => $query->where('role', $role))
            ->when($status === 'active', fn ($query) => $query->where('active', true))
            ->when($status === 'inactive', fn ($query) => $query->where('active', false))
            ->paginate(10)
            ->appends($request->only(['name', 'email', 'nom', 'role', 'status']));

        $postes = Poste::all();

        return view('users.index', compact('users', 'postes', 'name', 'email', 'nom'));
    }


    public function create()
    {
        $this->authorizeRole(['admin']);
        $postes = Poste::all();
        return view('users.create', compact('postes'));
    }

    public function store(Request $request)
    {
        $this->authorizeRole(['admin','tresorier']);
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'role' => 'required|in:tresorier,acct,accd,direction,damef,superviseur,admin',
            'active' => 'required|boolean',
            'poste_id' => 'required_unless:role,accd,direction,damef,admin|nullable|exists:postes,id',
        ]);

        $rolesSansPoste = ['accd', 'direction', 'damef', 'admin'];
        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make(Str::random(32)),
            'must_change_password' => true,
            'role' => $request->role,
            'active' => $request->active,
            'poste_id' => in_array($request->role, $rolesSansPoste, true) ? ($request->poste_id ?: null) : $request->poste_id,
            'peut_voir_damef' => $request->boolean('peut_voir_damef'),
            'peut_saisir_damef' => $request->boolean('peut_saisir_damef'),
            'peut_publier_damef' => $request->boolean('peut_publier_damef'),
            'peut_parametrer_damef' => $request->boolean('peut_parametrer_damef'),
        ]);

        $mailEnvoye = false;
        try {
            $token = Password::broker()->createToken($user);
            $setPasswordUrl = url(route('password.reset', [
                'token' => $token,
                'email' => $user->email,
            ], false));
            $expireMinutes = (int) config('auth.passwords.'.config('auth.defaults.passwords').'.expire', 60);

            $user->notify(new IdentifiantsConnexion(
                $setPasswordUrl,
                route('login'),
                $expireMinutes
            ));
            $mailEnvoye = true;
        } catch (\Throwable $e) {
            Log::warning('Échec envoi invitation utilisateur '.$user->email.': '.$e->getMessage());
        }

        if ($mailEnvoye) {
            alert()->success('Succès', 'Utilisateur créé. Un e-mail lui a été envoyé pour définir son mot de passe.');
        } else {
            alert()->warning('Attention', 'Utilisateur créé, mais l’e-mail d’activation n’a pas pu être envoyé.');
        }

        return redirect()->route('users.index');
    }

    /* public function edit(User $user)
    {
        $this->authorizeRole(['admin']);
        $postes = Poste::all();
        return view('users.edit', compact('user', 'postes'));
    }
 */

    public function edit(User $user)
    {
        $this->authorizeRole(['tresorier', 'admin']);
        if (Auth::user()->id !== $user->id && Auth::user()->role !== 'admin') {
            return redirect()->route('users.index')->with('error', 'Vous n\'êtes pas autorisé à modifier ces informations.');
        }

        $postes = Poste::all();
        return view('users.edit', compact('user', 'postes'));
    }

    /* public function update(Request $request, User $user)
    {
        $this->authorizeRole(['admin']);
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users,email,' . $user->id,
            'role' => 'required|in:tresorier,acct,direction,superviseur,admin',
            'active' => 'required|boolean', // Validation du statut actif/inactif
            'poste_id' => 'required|exists:postes,id',
        ]);

        $user->update($request->only(['name', 'email', 'role', 'active', 'poste_id']));

        if ($request->filled('password')) {
            $request->validate([
                'password' => 'required|string|min:8|confirmed',
            ]);
            $user->update(['password' => Hash::make($request->password)]);
        }
        alert()->success('Success', 'Utilisateur mis à jour avec succès.');
        return redirect()->route('users.index');
    } */
    /* public function update(Request $request, User $user)
    {
        $this->authorizeRole(['tresorier', 'admin']);
        // Vérification d'autorisation
        if (Auth::user()->id !== $user->id && Auth::user()->role !== 'admin') {
            return redirect()->route('users.index')->with('error', 'Vous n\'êtes pas autorisé à modifier ces informations.');
        }

        // Validation des données
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email,' . $user->id,
            'password' => 'nullable|min:4|confirmed',
        ]);

        // Mise à jour des informations de l'utilisateur
        $user->name = $request->input('name');
        $user->email = $request->input('email');

        // Mise à jour du mot de passe s'il est fourni
        if ($request->filled('password')) {
            $user->password = bcrypt($request->input('password'));
        }

        $user->save();

        return redirect()->route('users.index')->with('success', 'Informations mises à jour avec succès.');
    }
 */
    public function update(Request $request, User $user)
    {
        $validatedData = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users,email,' . $user->id,
            'password' => 'nullable|string|min:8|confirmed',
        ]);

        // Exclure le password des données de mise à jour principales
        unset($validatedData['password']);

        $isAdmin = Auth::user()->hasRole('admin');

        if (! $isAdmin) {
            // Ni trésorier ni ACCD/ACCT ne peuvent modifier rôle/active/poste
            $validatedData['role'] = $user->role;
            $validatedData['active'] = $user->active;
            $validatedData['poste_id'] = $user->poste_id;
        } else {
            $roleRaw = $request->input('role', $user->role);
            $activeRaw = $request->input('active', $user->active ? '1' : '0');
            $posteIdRaw = $request->input('poste_id', $user->poste_id);

            $additionalValidation = validator([
                'role' => $roleRaw,
                'active' => $activeRaw,
                'poste_id' => $posteIdRaw,
            ], [
                'role' => 'required|in:admin,tresorier,acct,accd,superviseur,direction,damef',
                'active' => 'required|boolean',
                'poste_id' => 'required_unless:role,accd,direction,damef,admin|nullable|exists:postes,id',
            ])->validate();

            if (in_array($additionalValidation['role'] ?? '', ['accd', 'direction', 'damef', 'admin'], true)
                && empty($additionalValidation['poste_id'])) {
                $additionalValidation['poste_id'] = null;
            }

            $validatedData = array_merge($validatedData, $additionalValidation);

            $validatedData['peut_voir_damef'] = $request->boolean('peut_voir_damef');
            $validatedData['peut_saisir_damef'] = $request->boolean('peut_saisir_damef');
            $validatedData['peut_publier_damef'] = $request->boolean('peut_publier_damef');
            $validatedData['peut_parametrer_damef'] = $request->boolean('peut_parametrer_damef');
        }

        // Mise à jour de l'utilisateur (sans le password)
        $user->update($validatedData);

        // Mettre à jour le mot de passe seulement s'il est fourni et non vide
        if ($request->filled('password')) {
            $user->update(['password' => Hash::make($request->password)]);
        }

        alert()->success('Success', 'Utilisateur mis à jour avec succès.');
        return redirect()->route('users.index');
    }


    public function destroy(User $user)
    {
        $this->authorizeRole(['admin']);
        $user->delete();
        alert()->success('Success', 'Utilisateur supprimé avec succès.');
        return redirect()->route('users.index');
    }

    public function deactivate(User $user)
    {
        $this->authorizeRole(['admin']);

        if (Auth::id() === $user->id) {
            alert()->error('Erreur', 'Vous ne pouvez pas suspendre votre propre compte.');

            return redirect()->route('users.index');
        }

        $user->update(['active' => false]);
        alert()->success('Succès', 'Compte suspendu avec succès.');

        return redirect()->route('users.index');
    }

    public function activate(User $user)
    {
        $this->authorizeRole(['admin']);
        $user->update(['active' => true]);
        alert()->success('Succès', 'Compte réactivé avec succès.');

        return redirect()->route('users.index');
    }
}
