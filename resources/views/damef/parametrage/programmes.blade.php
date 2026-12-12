@extends('layouts.master')

@section('title', 'Programmes DAMEF')

@section('content')
<div class="mb-4 d-flex flex-wrap justify-content-between gap-2">
    <div>
        <a href="{{ route('damef.parametres.index') }}" class="btn btn-outline-secondary btn-sm mb-2">Paramétrage</a>
        <h4 class="mb-0">Programmes</h4>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-4">
        <x-vuexy.card title="Nouveau programme" icon="tabler-plus">
            <form method="POST" action="{{ route('damef.programmes.store') }}">
                @csrf
                <div class="mb-3">
                    <label class="form-label">Code</label>
                    <input name="code" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Libellé</label>
                    <input name="libelle" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Couleur (badge)</label>
                    <input name="couleur" class="form-control" placeholder="primary, warning…">
                </div>
                <button class="btn btn-primary" type="submit">Créer</button>
            </form>
        </x-vuexy.card>
    </div>
    <div class="col-lg-8">
        <x-vuexy.card title="Liste" icon="tabler-list">
            <div class="table-responsive">
                <table class="table align-middle">
                    <thead><tr><th>Code</th><th>Libellé</th><th>Ordre</th><th>Actif</th><th></th></tr></thead>
                    <tbody>
                        @foreach($programmes as $p)
                            <tr>
                                <form method="POST" action="{{ route('damef.programmes.update', $p) }}">
                                    @csrf @method('PUT')
                                    <td><code>{{ $p->code }}</code></td>
                                    <td><input name="libelle" class="form-control form-control-sm" value="{{ $p->libelle }}"></td>
                                    <td style="width:90px"><input type="number" name="ordre" class="form-control form-control-sm" value="{{ $p->ordre }}"></td>
                                    <td><input type="checkbox" name="actif" value="1" @checked($p->actif)></td>
                                    <td><button class="btn btn-sm btn-primary" type="submit">OK</button></td>
                                </form>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-vuexy.card>
    </div>
</div>
@endsection
