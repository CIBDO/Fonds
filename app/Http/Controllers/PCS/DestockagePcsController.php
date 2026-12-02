<?php

namespace App\Http\Controllers\PCS;

use App\Http\Controllers\Controller;
use App\Models\DestockagePcs;
use App\Models\DestockagePcsPoste;
use App\Models\DeclarationPcs;
use App\Models\Poste;
use App\Models\BureauDouane;
use App\Services\ReversementPcsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use RealRashid\SweetAlert\Facades\Alert;
use Barryvdh\DomPDF\Facade\Pdf as PDF;
use Carbon\Carbon;

class DestockagePcsController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    /**
     * Vérifier que l'utilisateur est ACCT ou Admin
     */
    private function authorizeAcct()
    {
        $user = Auth::user();
        if (!in_array($user->role, ['acct', 'admin'])) {
            abort(403, 'Accès refusé. Cette fonctionnalité est réservée à l\'ACCT.');
        }
    }

    /**
     * Vérifier que l'utilisateur est ACCT, Admin ou ACCD (lecture seule)
     */
    private function authorizeLecture()
    {
        $user = Auth::user();
        if (!in_array($user->role, ['acct', 'admin', 'accd'])) {
            abort(403, 'Accès refusé.');
        }
    }

    /**
     * Collecte, reversement, règlements déjà effectués et solde disponible par entité (poste/bureau).
     *
     * Le solde disponible est limité au montant REVERSÉ (le règlement ne peut pas dépasser ce qui
     * a été reversé). Exception : pour un poste "reversement par l'ACCD" (ex. RGF), la base est
     * le montant collecté, le reversement étant constaté au moment du règlement.
     */
    private function collectesPourPeriode(string $programme, $mois, $annee): array
    {
        $declarations = DeclarationPcs::where('statut', 'valide')
            ->where('programme', $programme)
            ->where('mois', $mois)
            ->where('annee', $annee)
            ->with(['poste', 'bureauDouane'])
            ->get();

        $collectes = [];

        foreach ($declarations as $declaration) {
            $entiteId = $declaration->poste_id ?? 'bureau_' . $declaration->bureau_douane_id;

            if (!isset($collectes[$entiteId])) {
                $collectes[$entiteId] = [
                    'id' => $entiteId,
                    'nom' => $declaration->poste_id
                        ? ($declaration->poste->nom ?? 'N/A')
                        : ($declaration->bureauDouane->libelle ?? 'N/A'),
                    'type' => $declaration->poste_id ? 'poste' : 'bureau',
                    'poste_id' => $declaration->poste_id,
                    'bureau_douane_id' => $declaration->bureau_douane_id,
                    'reversement_par_acct' => $declaration->poste_id
                        ? (bool) ($declaration->poste->reversement_par_acct ?? false)
                        : false,
                    'montant_collecte' => 0,
                    'montant_reverse' => 0,
                    'montant_deja_destocke' => 0,
                    'solde_disponible' => 0,
                ];
            }

            $collectes[$entiteId]['montant_collecte'] += $declaration->montant_recouvrement;
            $collectes[$entiteId]['montant_reverse'] += $declaration->montant_reversement;
        }

        foreach ($collectes as &$collecte) {
            $dejaDestocke = ReversementPcsService::montantDestocke(
                $collecte['poste_id'] ? (int) $collecte['poste_id'] : null,
                $collecte['bureau_douane_id'] ? (int) $collecte['bureau_douane_id'] : null,
                $programme,
                (int) $mois,
                (int) $annee
            );

            $base = $collecte['reversement_par_acct']
                ? $collecte['montant_collecte']
                : $collecte['montant_reverse'];

            $collecte['montant_deja_destocke'] = $dejaDestocke;
            $collecte['solde_disponible'] = max(0, $base - $dejaDestocke);
        }
        unset($collecte);

        return $collectes;
    }

    /**
     * Vue de collecte - Afficher les fonds collectés par poste
     */
    public function collecte(Request $request)
    {
        $this->authorizeAcct();

        $programme = $request->get('programme', 'UEMOA');
        $mois = $request->get('mois', date('n'));
        $annee = $request->get('annee', date('Y'));

        $collectesParPoste = $this->collectesPourPeriode($programme, $mois, $annee);

        // Trier par nom
        usort($collectesParPoste, function ($a, $b) {
            return strcmp($a['nom'], $b['nom']);
        });

        // Générer les années et mois pour les filtres
        $annees = range(date('Y') - 2, date('Y') + 1);
        $moisList = [];
        for ($i = 1; $i <= 12; $i++) {
            $moisList[$i] = Carbon::create()->month($i)->locale('fr')->translatedFormat('F');
        }

        return view('pcs.destockages.collecte', compact(
            'collectesParPoste',
            'programme',
            'mois',
            'annee',
            'annees',
            'moisList'
        ));
    }

    /**
     * Formulaire de création de déstockage
     */
    public function create(Request $request)
    {
        $this->authorizeAcct();

        $programme = $request->get('programme', 'UEMOA');
        $mois = $request->get('mois', date('n'));
        $annee = $request->get('annee', date('Y'));

        $collectesParPoste = $this->collectesPourPeriode($programme, $mois, $annee);

        usort($collectesParPoste, function ($a, $b) {
            return strcmp($a['nom'], $b['nom']);
        });

        // Générer les années et mois pour les filtres
        $annees = range(date('Y') - 2, date('Y') + 1);
        $moisList = [];
        for ($i = 1; $i <= 12; $i++) {
            $moisList[$i] = Carbon::create()->month($i)->locale('fr')->translatedFormat('F');
        }

        return view('pcs.destockages.create', compact(
            'collectesParPoste',
            'programme',
            'mois',
            'annee',
            'annees',
            'moisList'
        ));
    }

    /**
     * Enregistrer un nouveau déstockage
     */
    public function store(Request $request)
    {
        $this->authorizeAcct();

        $validated = $request->validate([
            'programme' => 'required|in:UEMOA,AES',
            'periode_mois' => 'required|integer|between:1,12',
            'periode_annee' => 'required|integer|min:2020',
            'date_destockage' => 'required|date',
            'observation' => 'nullable|string',
            'postes' => 'required|array|min:1',
            'postes.*.id' => 'required|string',
            'postes.*.montant_destocke' => 'required|numeric|min:0.01',
        ]);

        // Filtrer les postes avec montant > 0 (seuls les postes sélectionnés sont envoyés)
        $postesSelectionnes = array_filter($validated['postes'], function($poste) {
            return isset($poste['montant_destocke']) && $poste['montant_destocke'] > 0;
        });

        if (empty($postesSelectionnes)) {
            Alert::error('Erreur', 'Veuillez sélectionner au moins un poste avec un montant à déstocker.');
            return redirect()->back()->withInput();
        }

        DB::beginTransaction();
        try {
            // Générer la référence
            $reference = DestockagePcs::genererReference(
                $validated['programme'],
                $validated['periode_mois'],
                $validated['periode_annee']
            );

            // Calculer le montant total
            $montantTotal = 0;
            foreach ($postesSelectionnes as $poste) {
                $montantTotal += $poste['montant_destocke'];
            }

            // Créer le déstockage
            $destockage = DestockagePcs::create([
                'reference_destockage' => $reference,
                'programme' => $validated['programme'],
                'periode_mois' => $validated['periode_mois'],
                'periode_annee' => $validated['periode_annee'],
                'montant_total_destocke' => $montantTotal,
                'date_destockage' => $validated['date_destockage'],
                'observation' => $validated['observation'] ?? null,
                'statut' => 'valide', // Automatiquement validé
                'cree_par' => Auth::id(),
            ]);

            // Créer les lignes de déstockage par poste
            foreach ($postesSelectionnes as $posteData) {
                $entiteId = $posteData['id'];
                $montantDestocke = $posteData['montant_destocke'];

                // Déterminer si c'est un poste ou un bureau
                if (str_starts_with($entiteId, 'bureau_')) {
                    $bureauId = str_replace('bureau_', '', $entiteId);
                    $posteId = null;
                } else {
                    $posteId = $entiteId;
                    $bureauId = null;
                }

                // Collecte, reversement et règlements déjà effectués pour cette entité
                $declarationsEntite = DeclarationPcs::where('statut', 'valide')
                    ->where('programme', $validated['programme'])
                    ->where('mois', $validated['periode_mois'])
                    ->where('annee', $validated['periode_annee'])
                    ->when(
                        $posteId,
                        fn ($q) => $q->where('poste_id', $posteId),
                        fn ($q) => $q->where('bureau_douane_id', $bureauId)
                    );

                $montantCollecte = (float) (clone $declarationsEntite)->sum('montant_recouvrement');
                $montantReverse = (float) (clone $declarationsEntite)->sum('montant_reversement');
                $montantDestocke = (float) $montantDestocke;

                $dejaDestocke = ReversementPcsService::montantDestocke(
                    $posteId ? (int) $posteId : null,
                    $bureauId ? (int) $bureauId : null,
                    $validated['programme'],
                    (int) $validated['periode_mois'],
                    (int) $validated['periode_annee']
                );

                // Base du règlement : le montant REVERSÉ. Exception : poste dont l'ACCD effectue
                // le reversement (ex. RGF) -> base = collecté, le reversement est constaté ci-dessous.
                $reverseParAcct = $posteId && ReversementPcsService::estReverseParAcct((int) $posteId);
                $baseReglement = $reverseParAcct ? $montantCollecte : $montantReverse;

                $soldeAvant = round($baseReglement - $dejaDestocke, 2);
                $soldeApres = round($soldeAvant - $montantDestocke, 2);

                // Vérifier que le montant à déstocker ne dépasse pas le disponible
                if (round($montantDestocke, 2) > $soldeAvant) {
                    $nomEntite = $posteId
                        ? (Poste::find($posteId)->nom ?? 'N/A')
                        : (BureauDouane::find($bureauId)->libelle ?? 'N/A');
                    $motif = $reverseParAcct ? 'collecté' : 'reversé';
                    throw new \Exception("{$nomEntite} : le montant à déstocker (" . number_format($montantDestocke, 0, ',', ' ') . " FCFA) dépasse le solde disponible (" . number_format(max($soldeAvant, 0), 0, ',', ' ') . " FCFA) calculé sur le montant {$motif}. Un règlement ne peut pas dépasser le montant reversé.");
                }

                DestockagePcsPoste::create([
                    'destockage_pcs_id' => $destockage->id,
                    'poste_id' => $posteId,
                    'bureau_douane_id' => $bureauId,
                    'montant_collecte' => $montantCollecte,
                    'montant_destocke' => $montantDestocke,
                    'solde_avant' => $soldeAvant,
                    'solde_apres' => $soldeApres,
                ]);

                // Poste dont l'ACCD reverse à sa place (ex. RGF) : le règlement constate le reversement
                if ($reverseParAcct) {
                    ReversementPcsService::aligner(
                        (int) $posteId,
                        $validated['programme'],
                        (int) $validated['periode_mois'],
                        (int) $validated['periode_annee']
                    );
                }
            }

            DB::commit();

            Alert::success('Succès', 'Déstockage créé avec succès');
            return redirect()->route('pcs.destockages.show', $destockage);

        } catch (\Exception $e) {
            DB::rollBack();
            Alert::error('Erreur', 'Erreur lors de la création du déstockage: ' . $e->getMessage());
            return redirect()->back()->withInput();
        }
    }

    /**
     * Liste des déstockages
     */
    public function index(Request $request)
    {
        $this->authorizeLecture();

        $query = DestockagePcs::with(['creePar', 'postes.poste', 'postes.bureauDouane'])
            ->orderBy('periode_annee', 'desc')
            ->orderBy('periode_mois', 'desc')
            ->orderBy('created_at', 'desc');

        // Filtres
        if ($request->filled('programme')) {
            $query->where('programme', $request->programme);
        }

        if ($request->filled('mois')) {
            $query->where('periode_mois', $request->mois);
        }

        if ($request->filled('annee')) {
            $query->where('periode_annee', $request->annee);
        }

        if ($request->filled('statut')) {
            $query->where('statut', $request->statut);
        }

        $destockages = $query->paginate(20);

        // Générer les années et mois pour les filtres
        $annees = range(date('Y') - 2, date('Y') + 1);
        $moisList = [];
        for ($i = 1; $i <= 12; $i++) {
            $moisList[$i] = Carbon::create()->month($i)->locale('fr')->translatedFormat('F');
        }

        return view('pcs.destockages.index', compact('destockages', 'annees', 'moisList'));
    }

    /**
     * Détail d'un déstockage
     */
    public function show(DestockagePcs $destockage)
    {
        $this->authorizeLecture();

        $destockage->load(['creePar', 'postes.poste', 'postes.bureauDouane']);

        return view('pcs.destockages.show', compact('destockage'));
    }

    /**
     * Générer le PDF du bordereau de déstockage
     */
    public function pdf(DestockagePcs $destockage)
    {
        $this->authorizeLecture();

        $destockage->load(['creePar', 'postes.poste', 'postes.bureauDouane']);

        $pdf = PDF::loadView('pcs.pdf.bordereau-destockage', compact('destockage'))
            ->setPaper('a4', 'portrait');

        return $pdf->download("Bordereau_Destockage_{$destockage->reference_destockage}.pdf");
    }

    /**
     * État de collecte PCS - Vue PDF
     */
    public function etatCollectePdf(Request $request)
    {
        $this->authorizeLecture();

        $programme = $request->get('programme', 'UEMOA');
        $annee = $request->get('annee', date('Y'));

        // Récupérer toutes les déclarations validées pour cette année et ce programme
        $declarations = DeclarationPcs::where('statut', 'valide')
            ->where('programme', $programme)
            ->where('annee', $annee)
            ->with(['poste', 'bureauDouane'])
            ->get();

        // Organiser par poste et par mois
        $collectesParPoste = [];
        $totalCollecteMensuel = array_fill(1, 12, 0);
        $totalDestockeMensuel = array_fill(1, 12, 0);
        $totalCollecteGeneral = 0;

        foreach ($declarations as $declaration) {
            $nomPoste = $declaration->poste_id
                ? ($declaration->poste->nom ?? 'N/A')
                : ($declaration->bureauDouane->libelle ?? 'N/A');

            if (!isset($collectesParPoste[$nomPoste])) {
                $collectesParPoste[$nomPoste] = [
                    'mois' => array_fill(1, 12, 0),
                    'total' => 0,
                ];
            }

            $montant = $declaration->montant_recouvrement;
            $collectesParPoste[$nomPoste]['mois'][$declaration->mois] += $montant;
            $collectesParPoste[$nomPoste]['total'] += $montant;
            $totalCollecteMensuel[$declaration->mois] += $montant;
            $totalCollecteGeneral += $montant;
        }

        // Calculer les déstockages
        $destockages = DestockagePcs::where('statut', 'valide')
            ->where('programme', $programme)
            ->where('periode_annee', $annee)
            ->with(['postes.poste', 'postes.bureauDouane'])
            ->get();

        $totalDestockeGeneral = 0;
        foreach ($destockages as $destockage) {
            foreach ($destockage->postes as $posteDestockage) {
                $totalDestockeMensuel[$destockage->periode_mois] += $posteDestockage->montant_destocke;
                $totalDestockeGeneral += $posteDestockage->montant_destocke;
            }
        }

        // Trier les postes par ordre alphabétique
        ksort($collectesParPoste);

        $pdf = PDF::loadView('pcs.pdf.etat-collecte-pcs', compact(
            'collectesParPoste',
            'totalCollecteMensuel',
            'totalDestockeMensuel',
            'totalCollecteGeneral',
            'totalDestockeGeneral',
            'programme',
            'annee'
        ))->setPaper('a4', 'landscape');

        return $pdf->download("Etat_Collecte_PCS_{$programme}_{$annee}.pdf");
    }

    /**
     * Vue des états interactifs
     */
    public function etats()
    {
        $this->authorizeLecture();

        return view('pcs.destockages.etats');
    }

    /**
     * État consolidé des déstockages - Vue PDF
     */
    public function etatConsolidePdf(Request $request)
    {
        $this->authorizeLecture();

        $programme = $request->get('programme', 'UEMOA');
        $annee = $request->get('annee', date('Y'));

        // Récupérer tous les déstockages validés pour cette année et ce programme
        $destockages = DestockagePcs::where('statut', 'valide')
            ->where('programme', $programme)
            ->where('periode_annee', $annee)
            ->with(['postes.poste', 'postes.bureauDouane'])
            ->get();

        // Organiser par poste et par mois
        $destockagesParPoste = [];
        $totalDestockeMensuel = array_fill(1, 12, 0);
        $totalDestockeGeneral = 0;

        foreach ($destockages as $destockage) {
            foreach ($destockage->postes as $posteDestockage) {
                $nomPoste = $posteDestockage->poste_id
                    ? ($posteDestockage->poste->nom ?? 'N/A')
                    : ($posteDestockage->bureauDouane->libelle ?? 'N/A');

                if (!isset($destockagesParPoste[$nomPoste])) {
                    $destockagesParPoste[$nomPoste] = [
                        'mois' => array_fill(1, 12, 0),
                        'total' => 0,
                    ];
                }

                $montant = $posteDestockage->montant_destocke;
                $destockagesParPoste[$nomPoste]['mois'][$destockage->periode_mois] += $montant;
                $destockagesParPoste[$nomPoste]['total'] += $montant;
                $totalDestockeMensuel[$destockage->periode_mois] += $montant;
                $totalDestockeGeneral += $montant;
            }
        }

        // Calculer le total collecté pour le ratio
        $totalCollecteGeneral = DeclarationPcs::where('statut', 'valide')
            ->where('programme', $programme)
            ->where('annee', $annee)
            ->sum('montant_recouvrement');

        // Trier les postes par ordre alphabétique
        ksort($destockagesParPoste);

        $pdf = PDF::loadView('pcs.pdf.etat-destockages-consolide', compact(
            'destockagesParPoste',
            'totalDestockeMensuel',
            'totalDestockeGeneral',
            'totalCollecteGeneral',
            'programme',
            'annee'
        ))->setPaper('a4', 'landscape');

        return $pdf->download("Etat_Destockages_Consolide_{$programme}_{$annee}.pdf");
    }
}
