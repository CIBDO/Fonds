@extends('layouts.master')

@section('title', 'Rubriques DAMEF')

@section('content')
<div class="mb-4">
    <a href="{{ route('damef.parametres.index') }}" class="btn btn-outline-secondary btn-sm mb-2">Paramétrage</a>
    <h4 class="mb-1">Catalogue des rubriques</h4>
    <p class="text-muted mb-0">Arbre, formules et droits d’ajout de sous-lignes</p>
</div>

<x-vuexy.card title="Ajouter une rubrique" icon="tabler-plus" class="mb-4">
    <form method="POST" action="{{ route('damef.rubriques.store') }}" class="row g-3">
        @csrf
        <div class="col-md-2"><input name="code" class="form-control" placeholder="Code (auto si vide)"></div>
        <div class="col-md-3"><input name="libelle" class="form-control" placeholder="Libellé" required></div>
        <div class="col-md-2">
            <select name="parent_id" class="form-select">
                <option value="">Racine</option>
                @foreach($parents as $p)
                    <option value="{{ $p->id }}">{{ $p->code }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <select name="type_ligne" class="form-select">
                <option value="saisie">saisie</option>
                <option value="calcul">calcul</option>
                <option value="groupe">groupe</option>
            </select>
        </div>
        <div class="col-md-2"><input name="formule" class="form-control" placeholder="Formule / SUM_CHILDREN"></div>
        <div class="col-md-1 form-check mt-2">
            <input class="form-check-input" type="checkbox" name="ajout_enfants_autorise" value="1" id="ajout">
            <label class="form-check-label small" for="ajout">+lignes</label>
        </div>
        <div class="col-12"><button class="btn btn-primary" type="submit">Ajouter</button></div>
    </form>
</x-vuexy.card>

<x-vuexy.card title="Arbre" icon="tabler-list-tree">
    <div class="table-responsive" style="max-height: 70vh;">
        <table class="table table-sm align-middle">
            <thead class="sticky-top table-light">
                <tr>
                    <th>Code</th>
                    <th>Libellé</th>
                    <th>Type</th>
                    <th>Formule</th>
                    <th>Ordre</th>
                    <th>Actif</th>
                    <th>+lignes</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @foreach($rubriques as $r)
                    <tr>
                        <form method="POST" action="{{ route('damef.rubriques.update', $r) }}">
                            @csrf @method('PUT')
                            <td><code>{{ $r->code }}</code></td>
                            <td><input name="libelle" class="form-control form-control-sm" value="{{ $r->libelle }}"></td>
                            <td>
                                <select name="type_ligne" class="form-select form-select-sm">
                                    @foreach(['saisie','calcul','groupe'] as $t)
                                        <option value="{{ $t }}" @selected($r->type_ligne === $t)>{{ $t }}</option>
                                    @endforeach
                                </select>
                            </td>
                            <td><input name="formule" class="form-control form-control-sm" value="{{ $r->formule }}"></td>
                            <td style="width:80px"><input type="number" name="ordre" class="form-control form-control-sm" value="{{ $r->ordre }}"></td>
                            <td><input type="checkbox" name="actif" value="1" @checked($r->actif)></td>
                            <td><input type="checkbox" name="ajout_enfants_autorise" value="1" @checked($r->ajout_enfants_autorise)></td>
                            <td>
                                <input type="hidden" name="style" value="{{ $r->style }}">
                                <input type="hidden" name="parent_id" value="{{ $r->parent_id }}">
                                <input type="hidden" name="afficher_dans_etat" value="1">
                                <button class="btn btn-sm btn-primary" type="submit">OK</button>
                            </td>
                        </form>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</x-vuexy.card>
@endsection
