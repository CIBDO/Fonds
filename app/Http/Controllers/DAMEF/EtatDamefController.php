<?php

namespace App\Http\Controllers\DAMEF;

use App\Http\Controllers\Controller;
use App\Http\Controllers\DAMEF\Concerns\AuthorizesDamef;
use App\Models\ProgrammeDamef;
use App\Services\DamefEtatService;
use App\Services\ExcelDamefService;
use Barryvdh\DomPDF\Facade\Pdf as PDF;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class EtatDamefController extends Controller
{
    use AuthorizesDamef;

    public function __construct(
        private DamefEtatService $etatService,
        private ExcelDamefService $excelService
    ) {
        $this->middleware('auth');
    }

    public function index(Request $request): View
    {
        $this->assertVoir();
        $programmes = ProgrammeDamef::actifs()->get();

        [$dateDebut, $dateFin] = $this->resoudrePeriode($request);

        $etat = null;
        if ($request->filled('programme_id') && $dateDebut && $dateFin) {
            $publiees = ! $this->userDamef()->peutSaisirDamef() || $request->boolean('publiees_uniquement', true);
            $etat = $this->etatService->construireEtat(
                (int) $request->programme_id,
                $dateDebut,
                $dateFin,
                $publiees
            );
        }

        return view('damef.etats.index', compact('programmes', 'dateDebut', 'dateFin', 'etat'));
    }

    public function pdf(Request $request)
    {
        $this->assertVoir();
        $request->validate([
            'programme_id' => ['required', 'exists:programmes_damef,id'],
            'date_debut' => ['required', 'date'],
            'date_fin' => ['required', 'date', 'after_or_equal:date_debut'],
        ]);

        $etat = $this->etatService->construireEtat(
            (int) $request->programme_id,
            $request->input('date_debut'),
            $request->input('date_fin'),
            true
        );

        $pdf = PDF::loadView('damef.pdf.etat-consolide', compact('etat'))
            ->setPaper('a3', 'landscape');

        $name = sprintf(
            'damef-etat-%s-%s-%s.pdf',
            $etat['programme']->code,
            $etat['date_debut'],
            $etat['date_fin']
        );

        return $pdf->download($name);
    }

    public function excel(Request $request): StreamedResponse
    {
        $this->assertVoir();
        $request->validate([
            'programme_id' => ['required', 'exists:programmes_damef,id'],
            'date_debut' => ['required', 'date'],
            'date_fin' => ['required', 'date', 'after_or_equal:date_debut'],
        ]);

        $etat = $this->etatService->construireEtat(
            (int) $request->programme_id,
            $request->input('date_debut'),
            $request->input('date_fin'),
            true
        );

        $name = sprintf(
            'damef-etat-%s-%s-%s.xlsx',
            $etat['programme']->code,
            $etat['date_debut'],
            $etat['date_fin']
        );

        return $this->excelService->telechargerEtat($etat, $name);
    }

    /**
     * @return array{0:?string,1:?string}
     */
    private function resoudrePeriode(Request $request): array
    {
        if ($request->filled('date_debut') && $request->filled('date_fin')) {
            return [
                Carbon::parse($request->input('date_debut'))->toDateString(),
                Carbon::parse($request->input('date_fin'))->toDateString(),
            ];
        }

        // Compatibilité liens dashboard (mois + année)
        if ($request->filled('mois') && $request->filled('annee')) {
            $debut = Carbon::create((int) $request->annee, (int) $request->mois, 1)->startOfMonth();

            return [$debut->toDateString(), $debut->copy()->endOfMonth()->toDateString()];
        }

        $aujourdHui = Carbon::today();

        return [
            $aujourdHui->copy()->startOfMonth()->toDateString(),
            $aujourdHui->toDateString(),
        ];
    }
}
