@extends('layouts.master')

@section('title', 'Tableau de Bord DAMEF')

@section('content')
@php
    $titre = match (true) {
        $user->hasRole('direction') => 'Direction — Plan de trésorerie',
        $user->hasRole('damef') => 'DAMEF — Plan de trésorerie',
        default => 'Plan de trésorerie de l\'État',
    };
@endphp

<x-vuexy.page-header
    :title="$titre"
    subtitle="Suivi des encaissements, dépenses incompréssibles et soldes à arbitrer"
/>

<x-vuexy.card title="Situation du mois" icon="tabler-report-money">
    <form method="GET" class="row g-3 mb-4 align-items-end">
        <div class="col-md-3">
            <label class="form-label">Programme</label>
            <select name="programme_id" class="form-select">
                @foreach($programmes as $p)
                    <option value="{{ $p->id }}" @selected($programmeId == $p->id)>{{ $p->libelle }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label">Comparer</label>
            <select name="comparer_id" class="form-select">
                <option value="">—</option>
                @foreach($programmes as $p)
                    <option value="{{ $p->id }}" @selected($comparerId == $p->id)>{{ $p->libelle }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label">Mois</label>
            <select name="mois" class="form-select">
                @foreach($moisList as $num => $nom)
                    <option value="{{ $num }}" @selected($mois === $num)>{{ $nom }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label">Année</label>
            <select name="annee" class="form-select">
                @foreach($annees as $a)
                    <option value="{{ $a }}" @selected($annee === $a)>{{ $a }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3 d-flex flex-wrap gap-2">
            <button class="btn btn-primary" type="submit">Afficher</button>
            <a href="{{ route('damef.etats.index', [
                    'programme_id' => $programmeId,
                    'date_debut' => sprintf('%04d-%02d-01', $annee, $mois),
                    'date_fin' => \Carbon\Carbon::create($annee, $mois, 1)->endOfMonth()->toDateString(),
                ]) }}"
               class="btn btn-label-secondary">État consolidé</a>
        </div>
    </form>

    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card bg-label-success text-center p-3 mb-0">
                <div class="h3 mb-1">{{ $stats['publiees'] }}</div>
                <small>Publiées</small>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card bg-label-warning text-center p-3 mb-0">
                <div class="h3 mb-1">{{ $stats['brouillons'] }}</div>
                <small>Brouillons</small>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card bg-label-primary text-center p-3 mb-0">
                <div class="h3 mb-1">{{ $stats['total'] }}</div>
                <small>Total du mois</small>
            </div>
        </div>
    </div>

    @if($principal['situation'])
        <p class="mb-3">
            Dernière publication :
            <strong>{{ $principal['situation']->date_situation->format('d/m/Y') }}</strong>
            ({{ $principal['programme']->libelle ?? '' }})
        </p>
    @else
        <p class="text-body-secondary mb-3">
            Pas encore de situation publiée pour {{ $moisList[$mois] ?? $mois }} {{ $annee }}.
            @if($user->peutSaisirDamef())
                <a href="{{ route('damef.situations.create') }}">Nouvelle saisie</a>
                ·
                <a href="{{ route('damef.import.create') }}">Import Excel</a>
            @endif
        </p>
    @endif

    <div class="row g-3 mb-2">
        @foreach($kpis as $kpi)
            @php
                $sous = '';
                if ($comparaison && $comparaison['situation']) {
                    $diff = ($principal['valeurs'][$kpi->id] ?? 0) - ($comparaison['valeurs'][$kpi->id] ?? 0);
                    $sous = ($comparaison['programme']->libelle ?? '') . ' : '
                        . format_montant_damef($comparaison['valeurs'][$kpi->id] ?? 0)
                        . ' (' . ($diff >= 0 ? '+' : '') . format_montant_damef($diff) . ')';
                }
            @endphp
            <div class="col-6 col-lg">
                <a href="{{ route('damef.etats.index', [
                        'programme_id' => $programmeId,
                        'date_debut' => sprintf('%04d-%02d-01', $annee, $mois),
                        'date_fin' => \Carbon\Carbon::create($annee, $mois, 1)->endOfMonth()->toDateString(),
                    ]) }}"
                   class="card h-100 text-body">
                    <div class="card-body">
                        <p class="mb-2 text-body-secondary small">{{ $kpi->libelle }}</p>
                        <h4 class="mb-0">{{ format_montant_damef($principal['valeurs'][$kpi->id] ?? 0) }}</h4>
                        @if($sous !== '')
                            <small class="text-body-secondary d-block mt-1">{{ $sous }}</small>
                        @endif
                    </div>
                </a>
            </div>
        @endforeach
    </div>
</x-vuexy.card>

@if(!empty($chartLabels) && !empty($chartSeries))
<div class="mt-4">
    <x-vuexy.card title="Évolution du mois" icon="tabler-chart-line">
        <div id="damefEvolutionChart" style="min-height: 300px;"></div>
    </x-vuexy.card>
</div>
@endif

@if($evolution->isNotEmpty())
<div class="mt-4">
    <x-vuexy.card title="Indicateurs par date" icon="tabler-table">
        <div class="table-responsive">
            <table class="table table-bordered table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Date</th>
                        @foreach($kpis as $kpi)
                            <th class="text-end">{{ $kpi->libelle }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach($evolution as $point)
                        <tr>
                            <td>{{ $point['date'] }}</td>
                            @foreach($kpis as $kpi)
                                <td class="text-end">{{ number_format($point['points'][$kpi->id] ?? 0, 1, ',', ' ') }}</td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </x-vuexy.card>
</div>
@endif

<div class="mt-4">
    <x-vuexy.card title="Dernières situations" icon="tabler-list">
        @if($user->peutSaisirDamef())
            <div class="mb-3 d-flex flex-wrap gap-2">
                <a href="{{ route('damef.situations.create') }}" class="btn btn-primary btn-sm">
                    <i class="icon-base ti tabler-plus me-1"></i>Nouvelle situation
                </a>
                <a href="{{ route('damef.situations.index') }}" class="btn btn-label-secondary btn-sm">Toutes les situations</a>
            </div>
        @endif
        <div class="table-responsive">
            <table class="table table-bordered table-hover align-middle mb-0" id="damefSituationsTable">
                <thead class="table-light">
                    <tr>
                        <th>Date</th>
                        <th>Programme</th>
                        <th>Période</th>
                        <th>Statut</th>
                        <th>Saisi par</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($dernieres as $s)
                        <tr>
                            <td>{{ $s->date_situation->format('d/m/Y') }}</td>
                            <td>{{ $s->programme->libelle }}</td>
                            <td>{{ $moisList[$s->mois] ?? $s->mois }} {{ $s->annee }}</td>
                            <td>
                                @if($s->estPubliee())
                                    <span class="badge bg-label-success">Publié</span>
                                @else
                                    <span class="badge bg-label-warning">Brouillon</span>
                                @endif
                            </td>
                            <td>{{ $s->saisiPar->name ?? '—' }}</td>
                            <td class="text-end">
                                <a href="{{ route('damef.situations.edit', $s) }}" class="btn btn-sm btn-label-primary">Ouvrir</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-body-secondary py-4">Aucune situation enregistrée.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-vuexy.card>
</div>
@endsection

@if(!empty($chartLabels) && !empty($chartSeries))
@include('partials.vuexy.apexcharts-assets')
@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const el = document.querySelector('#damefEvolutionChart');
    if (!el || typeof ApexCharts === 'undefined') return;
    new ApexCharts(el, {
        chart: { type: 'line', height: 300, toolbar: { show: false }, fontFamily: 'inherit' },
        series: @json($chartSeries),
        xaxis: { categories: @json($chartLabels) },
        stroke: { curve: 'straight', width: 2 },
        dataLabels: { enabled: false },
        legend: { position: 'top' },
        grid: { borderColor: '#ebe9f1' },
        yaxis: { labels: { formatter: (v) => new Intl.NumberFormat('fr-FR').format(v) } },
        tooltip: { y: { formatter: (v) => new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 1 }).format(v) } },
        colors: ['#28c76f', '#ea5455', '#00cfe8'],
    }).render();
});
</script>
@endpush
@endif
