<?php

namespace App\Http\Controllers\DAMEF;

use App\Http\Controllers\Controller;
use App\Http\Controllers\DAMEF\Concerns\AuthorizesDamef;
use App\Models\AnnexeCatalogueDamef;
use App\Models\AnnexeColonneDamef;
use App\Models\AnnexeTypeDamef;
use App\Models\KpiDamef;
use App\Models\ParametreDamef;
use App\Models\RubriqueDamef;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RealRashid\SweetAlert\Facades\Alert;

class ParametreDamefController extends Controller
{
    use AuthorizesDamef;

    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index(): View
    {
        $this->assertParametrer();
        $parametres = ParametreDamef::orderBy('cle')->get();
        $kpis = KpiDamef::with('rubrique')->orderBy('ordre')->get();
        $rubriques = RubriqueDamef::orderBy('ordre')->get(['id', 'code', 'libelle']);
        $annexes = AnnexeTypeDamef::with(['colonnes', 'catalogue'])->orderBy('ordre')->get();

        return view('damef.parametrage.index', compact('parametres', 'kpis', 'rubriques', 'annexes'));
    }

    public function updateParametres(Request $request): RedirectResponse
    {
        $this->assertParametrer();
        $data = $request->validate([
            'params' => ['required', 'array'],
            'params.*' => ['nullable', 'string', 'max:2000'],
        ]);
        foreach ($data['params'] as $cle => $valeur) {
            ParametreDamef::setValeur($cle, $valeur);
        }
        Alert::success('Enregistré', 'Paramètres mis à jour.');
        return back();
    }

    public function storeKpi(Request $request): RedirectResponse
    {
        $this->assertParametrer();
        $data = $request->validate([
            'rubrique_id' => ['required', 'exists:rubriques_damef,id'],
            'libelle' => ['required', 'string', 'max:255'],
            'icone' => ['nullable', 'string', 'max:60'],
            'couleur' => ['nullable', 'string', 'max:30'],
            'ordre' => ['nullable', 'integer', 'min:0'],
        ]);
        $data['actif'] = true;
        $data['ordre'] = $data['ordre'] ?? ((int) KpiDamef::max('ordre') + 1);
        KpiDamef::create($data);
        Alert::success('KPI ajouté', '');
        return back();
    }

    public function updateKpi(Request $request, KpiDamef $kpi): RedirectResponse
    {
        $this->assertParametrer();
        $data = $request->validate([
            'libelle' => ['required', 'string', 'max:255'],
            'icone' => ['nullable', 'string', 'max:60'],
            'couleur' => ['nullable', 'string', 'max:30'],
            'ordre' => ['nullable', 'integer', 'min:0'],
            'actif' => ['nullable', 'boolean'],
        ]);
        $data['actif'] = $request->boolean('actif');
        $kpi->update($data);
        Alert::success('KPI mis à jour', '');
        return back();
    }

    public function storeAnnexeType(Request $request): RedirectResponse
    {
        $this->assertParametrer();
        $data = $request->validate([
            'code' => ['required', 'string', 'max:50', 'unique:annexes_types_damef,code'],
            'libelle' => ['required', 'string', 'max:255'],
            'mode' => ['required', 'in:lignes_libres,lignes_catalogue'],
            'ordre' => ['nullable', 'integer', 'min:0'],
        ]);
        $data['actif'] = true;
        $data['ordre'] = $data['ordre'] ?? ((int) AnnexeTypeDamef::max('ordre') + 1);
        AnnexeTypeDamef::create($data);
        Alert::success('Annexe créée', '');
        return back();
    }

    public function storeAnnexeColonne(Request $request): RedirectResponse
    {
        $this->assertParametrer();
        $data = $request->validate([
            'annexe_type_id' => ['required', 'exists:annexes_types_damef,id'],
            'code' => ['required', 'string', 'max:50'],
            'libelle' => ['required', 'string', 'max:255'],
            'type_donnee' => ['required', 'in:texte,decimal,calcul'],
            'formule' => ['nullable', 'string', 'max:255'],
            'ordre' => ['nullable', 'integer', 'min:0'],
        ]);
        $data['ordre'] = $data['ordre'] ?? ((int) AnnexeColonneDamef::where('annexe_type_id', $data['annexe_type_id'])->max('ordre') + 1);
        AnnexeColonneDamef::create($data);
        Alert::success('Colonne ajoutée', '');
        return back();
    }

    public function storeAnnexeCatalogue(Request $request): RedirectResponse
    {
        $this->assertParametrer();
        $data = $request->validate([
            'annexe_type_id' => ['required', 'exists:annexes_types_damef,id'],
            'code' => ['nullable', 'string', 'max:50'],
            'libelle' => ['required', 'string', 'max:255'],
            'ordre' => ['nullable', 'integer', 'min:0'],
        ]);
        $data['actif'] = true;
        $data['ordre'] = $data['ordre'] ?? ((int) AnnexeCatalogueDamef::where('annexe_type_id', $data['annexe_type_id'])->max('ordre') + 1);
        AnnexeCatalogueDamef::create($data);
        Alert::success('Ligne catalogue ajoutée', '');
        return back();
    }
}
