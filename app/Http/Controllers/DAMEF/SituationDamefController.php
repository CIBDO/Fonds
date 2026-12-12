<?php

namespace App\Http\Controllers\DAMEF;

use App\Http\Controllers\Controller;
use App\Http\Controllers\DAMEF\Concerns\AuthorizesDamef;
use App\Models\AnnexeCatalogueDamef;
use App\Models\AnnexeLigneDamef;
use App\Models\AnnexeTypeDamef;
use App\Models\AnnexeValeurDamef;
use App\Models\ProgrammeDamef;
use App\Models\RubriqueDamef;
use App\Models\SituationDamef;
use App\Models\ValeurDamef;
use App\Services\DamefAnnexeCalculService;
use App\Services\DamefCalculService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RealRashid\SweetAlert\Facades\Alert;

class SituationDamefController extends Controller
{
    use AuthorizesDamef;

    public function __construct(
        private DamefCalculService $calcul,
        private DamefAnnexeCalculService $annexeCalcul
    ) {
        $this->middleware('auth');
    }

    public function index(Request $request): View
    {
        $this->assertVoir();

        $query = SituationDamef::with(['programme', 'saisiPar'])
            ->orderByDesc('date_situation');

        if ($request->filled('programme_id')) {
            $query->where('programme_id', $request->programme_id);
        }
        if ($request->filled('mois')) {
            $query->where('mois', $request->mois);
        }
        if ($request->filled('annee')) {
            $query->where('annee', $request->annee);
        }
        if ($request->filled('statut')) {
            $query->where('statut', $request->statut);
        }

        $situations = $query->paginate(20)->appends($request->query());
        $programmes = ProgrammeDamef::actifs()->get();
        $moisList = SituationDamef::moisList();
        $annees = range((int) date('Y') + 1, (int) date('Y') - 5);

        return view('damef.situations.index', compact('situations', 'programmes', 'moisList', 'annees'));
    }

    public function create(): View
    {
        $this->assertSaisir();
        $programmes = ProgrammeDamef::actifs()->get();

        return view('damef.situations.create', compact('programmes'));
    }

    public function store(Request $request): RedirectResponse
    {
        $this->assertSaisir();

        $data = $request->validate([
            'programme_id' => ['required', 'exists:programmes_damef,id'],
            'date_situation' => ['required', 'date'],
            'observation_generale' => ['nullable', 'string', 'max:2000'],
        ]);

        $date = \Carbon\Carbon::parse($data['date_situation']);

        $exists = SituationDamef::where('programme_id', $data['programme_id'])
            ->whereDate('date_situation', $date->toDateString())
            ->exists();
        if ($exists) {
            Alert::error('Erreur', 'Une situation existe déjà pour ce programme à cette date.');
            return back()->withInput();
        }

        $situation = SituationDamef::create([
            'programme_id' => $data['programme_id'],
            'date_situation' => $date->toDateString(),
            'annee' => (int) $date->year,
            'mois' => (int) $date->month,
            'statut' => 'brouillon',
            'saisi_par' => $this->userDamef()->id,
            'observation_generale' => $data['observation_generale'] ?? null,
        ]);

        $this->preparerAnnexesCatalogue($situation);

        Alert::success('Créée', 'Situation créée. Vous pouvez saisir les montants.');
        return redirect()->route('damef.situations.edit', $situation);
    }

    public function edit(SituationDamef $situation): View
    {
        $this->assertVoir();
        $peutSaisir = $this->userDamef()->peutSaisirDamef() && $situation->estBrouillon();

        $rubriques = RubriqueDamef::query()->where('actif', true)->orderBy('ordre')->get();
        $niveaux = $this->calcul->niveaux($rubriques);
        $valeurs = $situation->valeurs()->get()->keyBy('rubrique_id');
        $calc = $this->calcul->calculerSituation($situation, $rubriques);

        $racines = $rubriques->whereNull('parent_id')->values();
        $enfants = $rubriques->groupBy('parent_id');

        $annexesTypes = AnnexeTypeDamef::actifs()->with(['colonnes', 'catalogue' => fn ($q) => $q->where('actif', true)])->get();
        $situation->load(['annexesLignes.valeurs', 'annexesLignes.catalogue']);

        $annexesCalculees = [];
        foreach ($annexesTypes as $type) {
            foreach ($situation->annexesLignes->where('annexe_type_id', $type->id) as $ligneAnnexe) {
                $annexesCalculees[$ligneAnnexe->id] = $this->annexeCalcul->valeursLigne($ligneAnnexe, $type->colonnes);
            }
        }

        return view('damef.situations.edit', compact(
            'situation', 'rubriques', 'niveaux', 'valeurs', 'calc',
            'racines', 'enfants', 'annexesTypes', 'peutSaisir', 'annexesCalculees'
        ));
    }

    public function update(Request $request, SituationDamef $situation): RedirectResponse|JsonResponse
    {
        $this->assertSaisir();
        if ($situation->estPubliee() && !$this->userDamef()->peutPublierDamef()) {
            abort(403, 'Situation publiée : modification interdite.');
        }

        $data = $request->validate([
            'observation_generale' => ['nullable', 'string', 'max:2000'],
            'montants' => ['nullable', 'array'],
            'montants.*' => ['nullable'],
            'observations' => ['nullable', 'array'],
            'observations.*' => ['nullable', 'string', 'max:500'],
            'annexes' => ['nullable', 'array'],
        ]);

        $situation->update([
            'observation_generale' => $data['observation_generale'] ?? $situation->observation_generale,
            'saisi_par' => $this->userDamef()->id,
        ]);

        $rubriquesSaisie = RubriqueDamef::query()
            ->where('actif', true)
            ->where('type_ligne', 'saisie')
            ->where('saisie_autorisee', true)
            ->pluck('id')
            ->all();

        foreach ($data['montants'] ?? [] as $rubriqueId => $montant) {
            $rubriqueId = (int) $rubriqueId;
            if (!in_array($rubriqueId, $rubriquesSaisie, true)) {
                continue;
            }
            ValeurDamef::updateOrCreate(
                ['situation_id' => $situation->id, 'rubrique_id' => $rubriqueId],
                [
                    'montant' => parse_montant_damef($montant),
                    'observation' => $data['observations'][$rubriqueId] ?? null,
                ]
            );
        }

        $this->sauverAnnexes($situation, $data['annexes'] ?? []);

        if ($request->wantsJson() || $request->ajax()) {
            $calc = $this->calcul->calculerSituation($situation->fresh('valeurs'));
            return response()->json(['ok' => true, 'montants' => $calc['par_id'], 'erreurs' => $calc['erreurs']]);
        }

        Alert::success('Enregistré', 'Situation mise à jour.');
        return redirect()->route('damef.situations.edit', $situation);
    }

    public function publier(SituationDamef $situation): RedirectResponse
    {
        $this->assertPublier();
        $situation->update([
            'statut' => 'publie',
            'publie_par' => $this->userDamef()->id,
            'publie_at' => now(),
        ]);
        Alert::success('Publiée', 'La situation est visible pour les décideurs.');
        return back();
    }

    public function depublier(SituationDamef $situation): RedirectResponse
    {
        $this->assertPublier();
        $situation->update([
            'statut' => 'brouillon',
            'publie_par' => null,
            'publie_at' => null,
        ]);
        Alert::info('Dépubliée', 'La situation est repassée en brouillon.');
        return back();
    }

    public function destroy(SituationDamef $situation): RedirectResponse
    {
        $this->assertSaisir();
        if ($situation->estPubliee() && !$this->userDamef()->peutPublierDamef()) {
            abort(403);
        }
        $situation->delete();
        Alert::success('Supprimée', 'Situation supprimée.');
        return redirect()->route('damef.situations.index');
    }

    public function ajouterLigne(Request $request, SituationDamef $situation): RedirectResponse
    {
        $this->assertSaisir();

        $data = $request->validate([
            'parent_id' => ['required', 'exists:rubriques_damef,id'],
            'libelle' => ['required', 'string', 'max:255'],
            'montant' => ['nullable'],
        ]);

        $parent = RubriqueDamef::findOrFail($data['parent_id']);
        if (!$parent->ajout_enfants_autorise && !$this->userDamef()->peutParametrerDamef()) {
            abort(403, 'Ajout de lignes non autorisé sous cette rubrique.');
        }

        $ordre = (int) RubriqueDamef::where('parent_id', $parent->id)->max('ordre') + 1;
        $enfant = RubriqueDamef::create([
            'code' => RubriqueDamef::genererCode($data['libelle'], $parent->id),
            'libelle' => $data['libelle'],
            'parent_id' => $parent->id,
            'ordre' => $ordre,
            'actif' => true,
            'type_ligne' => 'saisie',
            'formule' => null,
            'style' => 'normal',
            'saisie_autorisee' => true,
            'afficher_dans_etat' => true,
            'afficher_dans_dashboard' => false,
            'ajout_enfants_autorise' => true,
        ]);

        if ($parent->type_ligne === 'groupe' || $parent->formule === null) {
            // parent groupe sans formule : s'assurer SUM_CHILDREN si c'était un groupe
        }
        if (in_array($parent->type_ligne, ['groupe', 'calcul'], true) && !$parent->formule) {
            $parent->update(['type_ligne' => 'calcul', 'formule' => 'SUM_CHILDREN', 'saisie_autorisee' => false]);
        }

        ValeurDamef::updateOrCreate(
            ['situation_id' => $situation->id, 'rubrique_id' => $enfant->id],
            ['montant' => parse_montant_damef($data['montant'] ?? 0)]
        );

        Alert::success('Ligne ajoutée', $enfant->libelle);
        return back();
    }

    public function ajouterAnnexeLigne(Request $request, SituationDamef $situation): RedirectResponse
    {
        $this->assertSaisir();
        $data = $request->validate([
            'annexe_type_id' => ['required', 'exists:annexes_types_damef,id'],
            'libelle_libre' => ['nullable', 'string', 'max:255'],
            'catalogue_id' => ['nullable', 'exists:annexes_catalogue_damef,id'],
        ]);

        $type = AnnexeTypeDamef::findOrFail($data['annexe_type_id']);
        $ordre = (int) AnnexeLigneDamef::where('situation_id', $situation->id)
            ->where('annexe_type_id', $type->id)->max('ordre') + 1;

        AnnexeLigneDamef::create([
            'situation_id' => $situation->id,
            'annexe_type_id' => $type->id,
            'catalogue_id' => $data['catalogue_id'] ?? null,
            'libelle_libre' => $data['libelle_libre'] ?? null,
            'ordre' => $ordre,
        ]);

        Alert::success('Ligne annexe ajoutée', '');
        return back();
    }

    public function supprimerAnnexeLigne(SituationDamef $situation, AnnexeLigneDamef $annexeLigne): RedirectResponse
    {
        $this->assertSaisir();
        if ($annexeLigne->situation_id !== $situation->id) {
            abort(404);
        }
        $annexeLigne->delete();
        Alert::success('Supprimée', 'Ligne annexe supprimée.');
        return back();
    }

    public function recalculer(SituationDamef $situation): JsonResponse
    {
        $this->assertVoir();
        $calc = $this->calcul->calculerSituation($situation->load('valeurs'));
        return response()->json($calc);
    }

    private function preparerAnnexesCatalogue(SituationDamef $situation): void
    {
        $types = AnnexeTypeDamef::actifs()->with(['catalogue' => fn ($q) => $q->where('actif', true)])->get();
        foreach ($types as $type) {
            if ($type->mode !== 'lignes_catalogue') {
                continue;
            }
            foreach ($type->catalogue as $item) {
                AnnexeLigneDamef::firstOrCreate(
                    [
                        'situation_id' => $situation->id,
                        'annexe_type_id' => $type->id,
                        'catalogue_id' => $item->id,
                    ],
                    ['ordre' => $item->ordre, 'libelle_libre' => null]
                );
            }
        }
    }

    private function sauverAnnexes(SituationDamef $situation, array $annexes): void
    {
        foreach ($annexes as $ligneId => $colonnes) {
            $ligne = AnnexeLigneDamef::where('situation_id', $situation->id)->find($ligneId);
            if (!$ligne) {
                continue;
            }
            foreach ($colonnes as $colonneId => $valeur) {
                $colonne = $ligne->type->colonnes()->find($colonneId)
                    ?? \App\Models\AnnexeColonneDamef::find($colonneId);
                if (!$colonne || $colonne->type_donnee === 'calcul') {
                    continue;
                }
                $payload = ['valeur_texte' => null, 'valeur_nombre' => null];
                if ($colonne->type_donnee === 'texte') {
                    $payload['valeur_texte'] = $valeur !== null && $valeur !== '' ? (string) $valeur : null;
                } else {
                    $payload['valeur_nombre'] = parse_montant_damef($valeur);
                }
                AnnexeValeurDamef::updateOrCreate(
                    ['ligne_id' => $ligne->id, 'colonne_id' => $colonne->id],
                    $payload
                );
            }
        }
    }
}
