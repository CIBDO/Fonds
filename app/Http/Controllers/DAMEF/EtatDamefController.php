<?php

namespace App\Http\Controllers\DAMEF;

use App\Http\Controllers\Controller;
use App\Http\Controllers\DAMEF\Concerns\AuthorizesDamef;
use App\Models\ProgrammeDamef;
use App\Models\SituationDamef;
use App\Services\DamefEtatService;
use App\Services\ExcelDamefService;
use Barryvdh\DomPDF\Facade\Pdf as PDF;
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
        $moisList = SituationDamef::moisList();
        $annees = range((int) date('Y') + 1, (int) date('Y') - 5);

        $etat = null;
        if ($request->filled('programme_id') && $request->filled('annee') && $request->filled('mois')) {
            $publiees = !$this->userDamef()->peutSaisirDamef() || $request->boolean('publiees_uniquement', true);
            $etat = $this->etatService->construireEtat(
                (int) $request->programme_id,
                (int) $request->annee,
                (int) $request->mois,
                $publiees,
                $request->input('date_max')
            );
        }

        return view('damef.etats.index', compact('programmes', 'moisList', 'annees', 'etat'));
    }

    public function pdf(Request $request)
    {
        $this->assertVoir();
        $request->validate([
            'programme_id' => ['required', 'exists:programmes_damef,id'],
            'annee' => ['required', 'integer'],
            'mois' => ['required', 'integer', 'min:1', 'max:12'],
        ]);

        $etat = $this->etatService->construireEtat(
            (int) $request->programme_id,
            (int) $request->annee,
            (int) $request->mois,
            true,
            $request->input('date_max')
        );

        $pdf = PDF::loadView('damef.pdf.etat-consolide', compact('etat'))
            ->setPaper('a3', 'landscape');

        $name = sprintf(
            'damef-etat-%s-%s-%02d.pdf',
            $etat['programme']->code,
            $etat['annee'],
            $etat['mois']
        );

        return $pdf->download($name);
    }

    public function excel(Request $request): StreamedResponse
    {
        $this->assertVoir();
        $request->validate([
            'programme_id' => ['required', 'exists:programmes_damef,id'],
            'annee' => ['required', 'integer'],
            'mois' => ['required', 'integer', 'min:1', 'max:12'],
        ]);

        $etat = $this->etatService->construireEtat(
            (int) $request->programme_id,
            (int) $request->annee,
            (int) $request->mois,
            true,
            $request->input('date_max')
        );

        $name = sprintf(
            'damef-etat-%s-%s-%02d.xlsx',
            $etat['programme']->code,
            $etat['annee'],
            $etat['mois']
        );

        return $this->excelService->telechargerEtat($etat, $name);
    }
}
