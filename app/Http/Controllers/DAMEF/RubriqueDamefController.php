<?php

namespace App\Http\Controllers\DAMEF;

use App\Http\Controllers\Controller;
use App\Http\Controllers\DAMEF\Concerns\AuthorizesDamef;
use App\Models\RubriqueDamef;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RealRashid\SweetAlert\Facades\Alert;

class RubriqueDamefController extends Controller
{
    use AuthorizesDamef;

    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index(): View
    {
        $this->assertParametrer();
        $rubriques = RubriqueDamef::orderBy('ordre')->get();
        $parents = RubriqueDamef::orderBy('ordre')->get(['id', 'code', 'libelle']);
        return view('damef.parametrage.rubriques', compact('rubriques', 'parents'));
    }

    public function store(Request $request): RedirectResponse
    {
        $this->assertParametrer();
        $data = $request->validate([
            'code' => ['nullable', 'string', 'max:80', 'unique:rubriques_damef,code'],
            'libelle' => ['required', 'string', 'max:255'],
            'parent_id' => ['nullable', 'exists:rubriques_damef,id'],
            'type_ligne' => ['required', 'in:saisie,groupe,calcul'],
            'formule' => ['nullable', 'string', 'max:255'],
            'style' => ['nullable', 'string', 'max:30'],
            'ordre' => ['nullable', 'integer', 'min:0'],
            'ajout_enfants_autorise' => ['nullable', 'boolean'],
        ]);

        $data['code'] = $data['code'] ?: RubriqueDamef::genererCode($data['libelle'], $data['parent_id'] ?? null);
        $data['ordre'] = $data['ordre'] ?? ((int) RubriqueDamef::where('parent_id', $data['parent_id'] ?? null)->max('ordre') + 1);
        $data['actif'] = true;
        $data['style'] = $data['style'] ?? 'normal';
        $data['saisie_autorisee'] = $data['type_ligne'] === 'saisie';
        $data['afficher_dans_etat'] = true;
        $data['ajout_enfants_autorise'] = $request->boolean('ajout_enfants_autorise');

        RubriqueDamef::create($data);
        Alert::success('Créée', 'Rubrique ajoutée.');
        return back();
    }

    public function update(Request $request, RubriqueDamef $rubrique): RedirectResponse
    {
        $this->assertParametrer();
        $data = $request->validate([
            'libelle' => ['required', 'string', 'max:255'],
            'parent_id' => ['nullable', 'exists:rubriques_damef,id'],
            'type_ligne' => ['required', 'in:saisie,groupe,calcul'],
            'formule' => ['nullable', 'string', 'max:255'],
            'style' => ['nullable', 'string', 'max:30'],
            'ordre' => ['nullable', 'integer', 'min:0'],
            'actif' => ['nullable', 'boolean'],
            'ajout_enfants_autorise' => ['nullable', 'boolean'],
            'afficher_dans_etat' => ['nullable', 'boolean'],
            'afficher_dans_dashboard' => ['nullable', 'boolean'],
        ]);

        if (($data['parent_id'] ?? null) == $rubrique->id) {
            Alert::error('Erreur', 'Une rubrique ne peut pas être son propre parent.');
            return back();
        }

        $data['actif'] = $request->boolean('actif');
        $data['ajout_enfants_autorise'] = $request->boolean('ajout_enfants_autorise');
        $data['afficher_dans_etat'] = $request->boolean('afficher_dans_etat');
        $data['afficher_dans_dashboard'] = $request->boolean('afficher_dans_dashboard');
        $data['saisie_autorisee'] = $data['type_ligne'] === 'saisie';

        $rubrique->update($data);
        Alert::success('Mis à jour', 'Rubrique enregistrée.');
        return back();
    }
}
