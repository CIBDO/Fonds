@extends('layouts.master')

@section('title', 'Prévisualisation import DAMEF')

@section('content')
<div class="mb-4">
    <h4 class="mb-1">Prévisualisation de l’import</h4>
    <p class="text-muted mb-0">Vérifiez le mapping avant d’écrire en base</p>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card"><div class="card-body">
            <div class="text-muted small">Dates détectées</div>
            <div class="fs-4 fw-bold">{{ count($preview['dates']) }}</div>
            <div class="small">{{ implode(' · ', $preview['dates']) }}</div>
        </div></div>
    </div>
    <div class="col-md-4">
        <div class="card"><div class="card-body">
            <div class="text-muted small">Rubriques saisies mappées</div>
            <div class="fs-4 fw-bold text-success">{{ count($preview['matches']) }}</div>
        </div></div>
    </div>
    <div class="col-md-4">
        <div class="card"><div class="card-body">
            <div class="text-muted small">Lignes non mappées</div>
            <div class="fs-4 fw-bold text-warning">{{ count($preview['unmatched']) }}</div>
        </div></div>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-7">
        <x-vuexy.card title="Correspondances" icon="tabler-link">
            <div class="table-responsive" style="max-height: 420px;">
                <table class="table table-sm">
                    <thead><tr><th>Ligne</th><th>Excel</th><th>Code DAMEF</th></tr></thead>
                    <tbody>
                        @foreach($preview['matches'] as $m)
                            <tr>
                                <td>{{ $m['ligne'] }}</td>
                                <td>{{ $m['excel'] }}</td>
                                <td><code>{{ $m['code'] }}</code></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-vuexy.card>
    </div>
    <div class="col-lg-5">
        <x-vuexy.card title="Non mappées (ignorées ou calculées)" icon="tabler-alert-triangle" class="mb-4">
            <div class="table-responsive" style="max-height: 280px;">
                <table class="table table-sm">
                    <thead><tr><th>Ligne</th><th>Libellé Excel</th></tr></thead>
                    <tbody>
                        @forelse($preview['unmatched'] as $u)
                            <tr>
                                <td>{{ $u['ligne'] }}</td>
                                <td>{{ $u['excel'] }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="2" class="text-muted">Aucune</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-vuexy.card>

        <x-vuexy.card title="Confirmer" icon="tabler-check">
            <form method="POST" action="{{ route('damef.import.store') }}">
                @csrf
                <input type="hidden" name="path" value="{{ $path }}">
                <input type="hidden" name="programme_id" value="{{ $programmeId }}">
                @if($publier)
                    <input type="hidden" name="publier" value="1">
                @endif
                <p class="small text-muted">
                    Les montants saisis du fichier seront injectés dans les situations du programme choisi.
                    Les formules (totaux, marges, soldes) seront recalculées automatiquement.
                </p>
                <div class="d-flex flex-wrap gap-2">
                    <button type="submit" class="btn btn-success">
                        <i class="icon-base ti tabler-database-import me-1"></i>Importer maintenant
                    </button>
                    <a href="{{ route('damef.import.create') }}" class="btn btn-outline-secondary">Annuler</a>
                </div>
            </form>
        </x-vuexy.card>
    </div>
</div>
@endsection
