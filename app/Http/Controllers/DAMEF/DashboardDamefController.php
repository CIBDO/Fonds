<?php

namespace App\Http\Controllers\DAMEF;

use App\Http\Controllers\Controller;
use App\Http\Controllers\DAMEF\Concerns\AuthorizesDamef;
use App\Models\KpiDamef;
use App\Models\ProgrammeDamef;
use App\Models\SituationDamef;
use App\Services\DamefCalculService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardDamefController extends Controller
{
    use AuthorizesDamef;

    public function __construct(private DamefCalculService $calcul)
    {
        $this->middleware('auth');
    }

    public function index(Request $request): View
    {
        $this->assertVoir();

        $programmes = ProgrammeDamef::actifs()->get();
        $programmeId = (int) ($request->input('programme_id') ?: $programmes->first()?->id);
        $comparerId = $request->filled('comparer_id') ? (int) $request->comparer_id : null;

        // Par défaut : dernière situation publiée du programme (évite un mois vide)
        $dernierePub = SituationDamef::query()
            ->where('programme_id', $programmeId)
            ->where('statut', 'publie')
            ->orderByDesc('date_situation')
            ->first();

        $annee = (int) ($request->input('annee') ?: ($dernierePub?->annee ?? date('Y')));
        $mois = (int) ($request->input('mois') ?: ($dernierePub?->mois ?? date('n')));

        $kpis = KpiDamef::actifs()->with('rubrique')->get();
        $principal = $this->snapshotProgramme($programmeId, $annee, $mois, $kpis);
        $comparaison = $comparerId ? $this->snapshotProgramme($comparerId, $annee, $mois, $kpis) : null;

        $situationsMois = SituationDamef::query()
            ->with(['programme', 'saisiPar'])
            ->where('programme_id', $programmeId)
            ->where('annee', $annee)
            ->where('mois', $mois)
            ->orderByDesc('date_situation')
            ->get();

        $evolution = $situationsMois
            ->where('statut', 'publie')
            ->sortBy('date_situation')
            ->values()
            ->map(function (SituationDamef $s) use ($kpis) {
                $calc = $this->calcul->calculerSituation($s);
                $points = [];
                foreach ($kpis as $kpi) {
                    $points[$kpi->id] = $calc['par_id'][$kpi->rubrique_id] ?? 0;
                }

                return [
                    'date' => $s->date_situation->format('d/m'),
                    'points' => $points,
                ];
            });

        $stats = [
            'publiees' => $situationsMois->where('statut', 'publie')->count(),
            'brouillons' => $situationsMois->where('statut', 'brouillon')->count(),
            'total' => $situationsMois->count(),
            'programmes' => $programmes->count(),
        ];

        $dernieres = SituationDamef::with(['programme', 'saisiPar'])
            ->orderByDesc('date_situation')
            ->orderByDesc('id')
            ->limit(10)
            ->get();

        $chartLabels = $evolution->pluck('date')->values()->all();
        $chartSeries = [];
        foreach ($kpis->take(3) as $kpi) {
            $chartSeries[] = [
                'name' => $kpi->libelle,
                'data' => $evolution->map(fn ($p) => round((float) ($p['points'][$kpi->id] ?? 0), 1))->values()->all(),
            ];
        }

        $moisList = SituationDamef::moisList();
        $annees = range((int) date('Y') + 1, (int) date('Y') - 5);
        $user = $this->userDamef();

        return view('damef.dashboard.index', compact(
            'programmes', 'programmeId', 'comparerId', 'annee', 'mois',
            'kpis', 'principal', 'comparaison', 'evolution', 'moisList', 'annees',
            'stats', 'dernieres', 'chartLabels', 'chartSeries', 'user'
        ));
    }

    private function snapshotProgramme(int $programmeId, int $annee, int $mois, $kpis): array
    {
        $situation = SituationDamef::query()
            ->where('programme_id', $programmeId)
            ->where('annee', $annee)
            ->where('mois', $mois)
            ->where('statut', 'publie')
            ->orderByDesc('date_situation')
            ->first();

        $programme = ProgrammeDamef::find($programmeId);
        if (!$situation) {
            return [
                'programme' => $programme,
                'situation' => null,
                'valeurs' => [],
            ];
        }

        $calc = $this->calcul->calculerSituation($situation);
        $valeurs = [];
        foreach ($kpis as $kpi) {
            $valeurs[$kpi->id] = $calc['par_id'][$kpi->rubrique_id] ?? 0;
        }

        return [
            'programme' => $programme,
            'situation' => $situation,
            'valeurs' => $valeurs,
        ];
    }
}
