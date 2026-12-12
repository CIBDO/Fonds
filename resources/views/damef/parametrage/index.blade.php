@extends('layouts.master')

@section('title', 'Paramétrage DAMEF')

@section('content')
<div class="mb-4">
    <h4 class="mb-1">Paramétrage DAMEF</h4>
    <p class="text-muted mb-0">Titres, KPI, annexes — tout est modifiable sans redéploiement</p>
</div>

<div class="mb-3 d-flex flex-wrap gap-2">
    <a href="{{ route('damef.programmes.index') }}" class="btn btn-outline-primary btn-sm">Programmes</a>
    <a href="{{ route('damef.rubriques.index') }}" class="btn btn-outline-primary btn-sm">Rubriques</a>
</div>

<div class="row g-4">
    <div class="col-lg-6">
        <x-vuexy.card title="Paramètres généraux" icon="tabler-settings">
            <form method="POST" action="{{ route('damef.parametres.update') }}">
                @csrf
                @method('PUT')
                @foreach($parametres as $param)
                    <div class="mb-3">
                        <label class="form-label">{{ $param->cle }}</label>
                        <input type="text" name="params[{{ $param->cle }}]" class="form-control" value="{{ $param->valeur }}">
                    </div>
                @endforeach
                <button class="btn btn-primary" type="submit">Enregistrer</button>
            </form>
        </x-vuexy.card>
    </div>

    <div class="col-lg-6">
        <x-vuexy.card title="KPI dashboard" icon="tabler-chart-bar" class="mb-4">
            <form method="POST" action="{{ route('damef.parametres.kpis.store') }}" class="row g-2 mb-3">
                @csrf
                <div class="col-md-5">
                    <select name="rubrique_id" class="form-select" required>
                        <option value="">Rubrique…</option>
                        @foreach($rubriques as $r)
                            <option value="{{ $r->id }}">{{ $r->code }} — {{ $r->libelle }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <input type="text" name="libelle" class="form-control" placeholder="Libellé KPI" required>
                </div>
                <div class="col-md-3">
                    <button class="btn btn-outline-primary w-100" type="submit">Ajouter</button>
                </div>
            </form>
            <div class="table-responsive">
                <table class="table table-sm">
                    <thead><tr><th>Libellé</th><th>Rubrique</th><th>Actif</th><th></th></tr></thead>
                    <tbody>
                        @foreach($kpis as $kpi)
                            <tr>
                                <form method="POST" action="{{ route('damef.parametres.kpis.update', $kpi) }}">
                                    @csrf @method('PUT')
                                    <td><input class="form-control form-control-sm" name="libelle" value="{{ $kpi->libelle }}"></td>
                                    <td class="small">{{ $kpi->rubrique->code ?? '' }}</td>
                                    <td><input type="checkbox" name="actif" value="1" @checked($kpi->actif)></td>
                                    <td><button class="btn btn-sm btn-primary" type="submit">OK</button></td>
                                </form>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-vuexy.card>
    </div>

    <div class="col-12">
        <x-vuexy.card title="Types d'annexes" icon="tabler-paperclip">
            <form method="POST" action="{{ route('damef.parametres.annexes.store') }}" class="row g-2 mb-4">
                @csrf
                <div class="col-md-3"><input name="code" class="form-control" placeholder="code" required></div>
                <div class="col-md-4"><input name="libelle" class="form-control" placeholder="Libellé" required></div>
                <div class="col-md-3">
                    <select name="mode" class="form-select">
                        <option value="lignes_libres">Lignes libres</option>
                        <option value="lignes_catalogue">Catalogue</option>
                    </select>
                </div>
                <div class="col-md-2"><button class="btn btn-outline-primary w-100" type="submit">Créer</button></div>
            </form>

            @foreach($annexes as $annexe)
                <div class="border rounded p-3 mb-3">
                    <h6 class="mb-2">{{ $annexe->libelle }} <span class="badge bg-label-secondary">{{ $annexe->mode }}</span></h6>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <form method="POST" action="{{ route('damef.parametres.annexes.colonnes.store') }}" class="row g-2">
                                @csrf
                                <input type="hidden" name="annexe_type_id" value="{{ $annexe->id }}">
                                <div class="col-4"><input name="code" class="form-control form-control-sm" placeholder="code col" required></div>
                                <div class="col-4"><input name="libelle" class="form-control form-control-sm" placeholder="libellé" required></div>
                                <div class="col-3">
                                    <select name="type_donnee" class="form-select form-select-sm">
                                        <option value="decimal">decimal</option>
                                        <option value="texte">texte</option>
                                        <option value="calcul">calcul</option>
                                    </select>
                                </div>
                                <div class="col-1"><button class="btn btn-sm btn-outline-primary" type="submit">+</button></div>
                            </form>
                            <ul class="small mt-2 mb-0">
                                @foreach($annexe->colonnes as $col)
                                    <li>{{ $col->libelle }} ({{ $col->code }} / {{ $col->type_donnee }})</li>
                                @endforeach
                            </ul>
                        </div>
                        <div class="col-md-6">
                            <form method="POST" action="{{ route('damef.parametres.annexes.catalogue.store') }}" class="row g-2">
                                @csrf
                                <input type="hidden" name="annexe_type_id" value="{{ $annexe->id }}">
                                <div class="col-4"><input name="code" class="form-control form-control-sm" placeholder="code"></div>
                                <div class="col-6"><input name="libelle" class="form-control form-control-sm" placeholder="libellé catalogue" required></div>
                                <div class="col-2"><button class="btn btn-sm btn-outline-primary w-100" type="submit">+</button></div>
                            </form>
                            <ul class="small mt-2 mb-0">
                                @foreach($annexe->catalogue as $cat)
                                    <li>{{ $cat->libelle }}</li>
                                @endforeach
                            </ul>
                        </div>
                    </div>
                </div>
            @endforeach
        </x-vuexy.card>
    </div>
</div>
@endsection
