<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Notifications\IdentifiantsConnexion;
use Illuminate\Console\View\Components\Alert;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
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
        // On récupère tous les utilisateurs
        $users = User::where(function ($query) use ($name, $email, $nom, $role) {
            if ($name) {
                $query->where('name', 'like', '%' . $name . '%');
            }
            if ($email) {
                $query->where('email', 'like', '%' . $email . '%');
            }
            if ($nom) {
                $query->whereHas('poste', function ($query) use ($nom) {
                    $query->where('nom', 'like', '%' . $nom . '%');
                });
            }
            if ($role) {
                $query->where('role', $role);
            }

        })->paginate(10)->appends($request->only(['name', 'email', 'nom', 'role']));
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
            'password' => 'required|string|min:8|confirmed',
            'role' => 'required|in:tresorier,acct,accd,direction,damef,superviseur,admin',
            'active' => 'required|boolean',
            'poste_id' => 'required_unless:role,accd,direction,damef,admin|nullable|exists:postes,id',
        ]);

        $rolesSansPoste = ['accd', 'direction', 'damef', 'admin'];
        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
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
            $user->notify(new IdentifiantsConnexion(
                $request->password,
                route('login')
            ));
            $mailEnvoye = true;
        } catch (\Throwable $e) {
            Log::warning('Échec envoi identifiants utilisateur '.$user->email.': '.$e->getMessage());
        }

        if ($mailEnvoye) {
            alert()->success('Succès', 'Utilisateur créé. Identifiants envoyés par e-mail.');
        } else {
            alert()->warning('Attention', 'Utilisateur créé, mais l’e-mail des identifiants n’a pas pu être envoyé.');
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

        // Méthode pour désactiver un utilisateur
    public function deactivate(User $user)
    {
        try {
            $this->authorizeRole(['admin']);
            $user->update(['active' => false]);

            // Vérifier si c'est une requête AJAX
            if (request()->wantsJson() || request()->ajax()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Utilisateur désactivé avec succès.'
                ]);
            }

            alert()->success('Success', 'Utilisateur désactivé avec succès.');
            return redirect()->route('users.index');

        } catch (\Exception $e) {
            if (request()->wantsJson() || request()->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Erreur lors de la désactivation de l\'utilisateur.'
                ], 500);
            }

            alert()->error('Erreur', 'Erreur lors de la désactivation de l\'utilisateur.');
            return redirect()->route('users.index');
        }
    }

    // Méthode pour activer un utilisateur
    public function activate(User $user)
    {
        try {
            $this->authorizeRole(['admin']);
            $user->update(['active' => true]);

            // Vérifier si c'est une requête AJAX
            if (request()->wantsJson() || request()->ajax()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Utilisateur activé avec succès.'
                ]);
            }

            alert()->success('Success', 'Utilisateur activé avec succès.');
            return redirect()->route('users.index');

        } catch (\Exception $e) {
            if (request()->wantsJson() || request()->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Erreur lors de l\'activation de l\'utilisateur.'
                ], 500);
            }

            alert()->error('Erreur', 'Erreur lors de l\'activation de l\'utilisateur.');
            return redirect()->route('users.index');
        }
    }
}
