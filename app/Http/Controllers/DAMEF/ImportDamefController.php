<?php

namespace App\Http\Controllers\DAMEF;

use App\Http\Controllers\Controller;
use App\Http\Controllers\DAMEF\Concerns\AuthorizesDamef;
use App\Models\ProgrammeDamef;
use App\Services\ImportDamefExcelService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RealRashid\SweetAlert\Facades\Alert;

class ImportDamefController extends Controller
{
    use AuthorizesDamef;

    public function __construct(private ImportDamefExcelService $importService)
    {
        $this->middleware('auth');
    }

    public function create(): View
    {
        $this->assertSaisir();
        $programmes = ProgrammeDamef::actifs()->get();

        return view('damef.import.create', compact('programmes'));
    }

    public function preview(Request $request): View|RedirectResponse
    {
        $this->assertSaisir();
        $request->validate([
            'fichier' => ['required', 'file', 'mimes:xlsx,xls', 'max:10240'],
            'programme_id' => ['required', 'exists:programmes_damef,id'],
        ]);

        try {
            $preview = $this->importService->previsualiser($request->file('fichier'));
        } catch (\Throwable $e) {
            Alert::error('Import', $e->getMessage());
            return back();
        }

        $programmes = ProgrammeDamef::actifs()->get();
        $programmeId = (int) $request->programme_id;
        $publier = $request->boolean('publier');

        // Stocker temporairement le fichier pour l'étape confirm
        $path = $request->file('fichier')->store('damef-imports');

        return view('damef.import.preview', compact('preview', 'programmes', 'programmeId', 'publier', 'path'));
    }

    public function store(Request $request): RedirectResponse
    {
        $this->assertSaisir();
        $data = $request->validate([
            'path' => ['required', 'string'],
            'programme_id' => ['required', 'exists:programmes_damef,id'],
            'publier' => ['nullable', 'boolean'],
        ]);

        $relative = ltrim($data['path'], '/');
        $candidates = [
            storage_path('app/' . $relative),
            storage_path('app/private/' . $relative),
            \Illuminate\Support\Facades\Storage::path($relative),
        ];
        $fullPath = null;
        foreach ($candidates as $candidate) {
            if (is_file($candidate)) {
                $fullPath = $candidate;
                break;
            }
        }
        if (!$fullPath) {
            Alert::error('Import', 'Fichier temporaire introuvable. Relancez la prévisualisation.');
            return redirect()->route('damef.import.create');
        }

        try {
            $result = $this->importService->importer(
                $fullPath,
                (int) $data['programme_id'],
                $this->userDamef()->id,
                $request->boolean('publier')
            );
        } catch (\Throwable $e) {
            Alert::error('Import échoué', $e->getMessage());
            return redirect()->route('damef.import.create');
        } finally {
            @unlink($fullPath);
        }

        $msg = sprintf(
            '%d situation(s), %d valeur(s), %d annexe(s). Dates : %s',
            $result['situations'],
            $result['valeurs'],
            $result['annexes'],
            implode(', ', $result['dates'])
        );
        if (!empty($result['ignores'])) {
            $msg .= ' — ' . count($result['ignores']) . ' ligne(s) non mappée(s).';
        }

        Alert::success('Import terminé', $msg);
        return redirect()->route('damef.situations.index', [
            'programme_id' => $data['programme_id'],
        ]);
    }
}
