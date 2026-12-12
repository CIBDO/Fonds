@extends('layouts.master')

@section('title', 'État consolidé DAMEF')

@section('content')
<div class="mb-4">
    <h4 class="mb-1">État consolidé — Plan de trésorerie</h4>
    <p class="text-muted mb-0">Vue décideurs : rubriques × dates de situation publiées</p>
</div>

<x-vuexy.card title="Filtres" icon="tabler-filter" class="mb-4">
    <form method="GET" class="row g-3 align-items-end">
        <div class="col-md-3">
            <label class="form-label">Programme <span class="text-danger">*</span></label>
            <select name="programme_id" class="form-select" required>
                <option value="">Choisir…</option>
                @foreach($programmes as $p)
                    <option value="{{ $p->id }}" @selected(request('programme_id') == $p->id)>{{ $p->libelle }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label">Mois</label>
            <select name="mois" class="form-select" required>
                @foreach($moisList as $num => $nom)
                    <option value="{{ $num }}" @selected((int)request('mois', date('n')) === $num)>{{ $nom }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label">Année</label>
            <select name="annee" class="form-select" required>
                @foreach($annees as $a)
                    <option value="{{ $a }}" @selected((int)request('annee', date('Y')) === $a)>{{ $a }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label">Situation au (max)</label>
            <input type="date" name="date_max" value="{{ request('date_max') }}" class="form-control">
        </div>
        <div class="col-md-auto d-flex flex-wrap gap-2">
            <button class="btn btn-primary" type="submit">Afficher</button>
            @if($etat)
                <a class="btn btn-outline-danger"
                   href="{{ route('damef.etats.pdf', request()->query()) }}" target="_blank">PDF</a>
                <a class="btn btn-outline-success"
                   href="{{ route('damef.etats.excel', request()->query()) }}">Excel</a>
            @endif
        </div>
    </form>
</x-vuexy.card>

@if($etat)
    <x-vuexy.card :title="$etat['titre'].' — '.$etat['programme']->libelle" icon="tabler-report">
        <div class="d-flex flex-wrap justify-content-between gap-2 mb-3">
            <div>
                <div class="text-muted small">{{ $etat['sous_titre'] }} · ({{ $etat['unite'] }})</div>
                <div class="fw-semibold">{{ $etat['mois_libelle'] }} {{ $etat['annee'] }}
                    @if($etat['situation_au']) — situation au {{ $etat['situation_au'] }}@endif
                </div>
            </div>
        </div>

        @if(empty($etat['colonnes']))
            <div class="alert alert-warning mb-0">Aucune situation publiée pour cette période.</div>
        @else
            <div class="table-responsive damef-etat-table">
                <table class="table table-sm table-bordered align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="damef-sticky-col">Rubriques</th>
                            @foreach($etat['colonnes'] as $col)
                                <th class="text-end text-nowrap">{{ $col['label'] }}</th>
                            @endforeach
                            <th class="text-end">Total</th>
                            <th>Observations</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($etat['lignes'] as $ligne)
                            @php
                                $rowClass = match($ligne['style']) {
                                    'total' => 'table-secondary fw-bold',
                                    'marge' => 'table-warning fw-semibold',
                                    'titre' => 'table-light fw-bold text-uppercase',
                                    default => '',
                                };
                            @endphp
                            <tr class="{{ $rowClass }}">
                                <td class="damef-sticky-col" style="padding-left: {{ 8 + ($ligne['niveau'] * 14) }}px;">
                                    {{ $ligne['libelle'] }}
                                </td>
                                @foreach($etat['colonnes'] as $col)
                                    <td class="text-end text-nowrap">
                                        {{ number_format($ligne['valeurs'][$col['id']] ?? 0, 1, ',', ' ') }}
                                    </td>
                                @endforeach
                                <td class="text-end fw-semibold text-nowrap">{{ number_format($ligne['total'], 1, ',', ' ') }}</td>
                                <td class="small">{{ $ligne['observation'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-vuexy.card>

    @foreach($etat['annexes_export'] ?? [] as $annexe)
        <x-vuexy.card :title="$annexe['type']->libelle" icon="tabler-paperclip" class="mt-4">
            @if(empty($annexe['lignes']))
                <p class="text-muted mb-0">Aucune ligne pour cette période.</p>
            @else
                <div class="table-responsive">
                    <table class="table table-sm table-bordered align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Désignation</th>
                                @foreach($etat['colonnes'] as $col)
                                    @foreach($annexe['colonnes'] as $acol)
                                        <th class="text-end text-nowrap">{{ $col['label'] }}<br><small>{{ $acol->libelle }}</small></th>
                                    @endforeach
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($annexe['lignes'] as $ligne)
                                <tr>
                                    <td>{{ $ligne['libelle'] }}</td>
                                    @foreach($etat['colonnes'] as $col)
                                        @foreach($annexe['colonnes'] as $acol)
                                            <td class="text-end">
                                                @php $v = $ligne['valeurs'][$col['id']][$acol->code] ?? null; @endphp
                                                @if($acol->type_donnee === 'texte')
                                                    {{ $v }}
                                                @else
                                                    {{ number_format((float) ($v ?? 0), 1, ',', ' ') }}
                                                @endif
                                            </td>
                                        @endforeach
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-vuexy.card>
    @endforeach
@endif
@endsection

@push('styles')
<style>
.damef-etat-table { max-height: 70vh; overflow: auto; }
.damef-sticky-col {
    position: sticky; left: 0; background: var(--bs-body-bg, #fff); z-index: 1; min-width: 240px;
}
thead .damef-sticky-col { z-index: 2; }
</style>
@endpush
