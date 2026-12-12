<?php

namespace App\Http\Controllers\DAMEF;

use App\Http\Controllers\Controller;
use App\Http\Controllers\DAMEF\Concerns\AuthorizesDamef;
use App\Models\ProgrammeDamef;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RealRashid\SweetAlert\Facades\Alert;

class ProgrammeDamefController extends Controller
{
    use AuthorizesDamef;

    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index(): View
    {
        $this->assertParametrer();
        $programmes = ProgrammeDamef::orderBy('ordre')->get();
        return view('damef.parametrage.programmes', compact('programmes'));
    }

    public function store(Request $request): RedirectResponse
    {
        $this->assertParametrer();
        $data = $request->validate([
            'code' => ['required', 'string', 'max:50', 'unique:programmes_damef,code'],
            'libelle' => ['required', 'string', 'max:255'],
            'couleur' => ['nullable', 'string', 'max:30'],
            'ordre' => ['nullable', 'integer', 'min:0'],
        ]);
        $data['actif'] = true;
        $data['ordre'] = $data['ordre'] ?? ((int) ProgrammeDamef::max('ordre') + 1);
        ProgrammeDamef::create($data);
        Alert::success('Créé', 'Programme ajouté.');
        return back();
    }

    public function update(Request $request, ProgrammeDamef $programme): RedirectResponse
    {
        $this->assertParametrer();
        $data = $request->validate([
            'libelle' => ['required', 'string', 'max:255'],
            'couleur' => ['nullable', 'string', 'max:30'],
            'ordre' => ['nullable', 'integer', 'min:0'],
            'actif' => ['nullable', 'boolean'],
        ]);
        $data['actif'] = $request->boolean('actif');
        $programme->update($data);
        Alert::success('Mis à jour', 'Programme enregistré.');
        return back();
    }
}
