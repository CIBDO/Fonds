@extends('layouts.master')

@section('title', 'État FNL — '.$periodeLibelle)

@section('content')
@php
    $estGlobal = $estGlobal ?? false;
    $afficherStatut = $afficherStatut ?? false;
    $colspan = $afficherStatut ? 6 : 5;
    $retourParams = array_filter([
        'mois' => $mois,
        'annee' => $annee,
        'poste_id' => $poste?->id,
    ], fn ($v) => $v !== null && $v !== '');
    $exportParams = array_merge($retourParams, ['etat' => $etat ?? 'valide']);
@endphp
<div class="d-flex justify-content-between flex-wrap gap-2 mb-4">
    <div>
        <h4 class="mb-1">{{ $estGlobal ? 'Situation globale FNL' : 'Tableau de paiement FNL' }} — {{ $etatLibelle ?? '' }}</h4>
        <div class="text-body-secondary">{{ $intituleOfficiel }} — {{ $periodeLibelle }}</div>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('fnl.paiements.index', $retourParams) }}" class="btn btn-label-secondary btn-sm">
            <i class="icon-base ti tabler-arrow-left me-1"></i>Retour
        </a>
        <a href="{{ route('fnl.paiements.situation-mensuelle', $exportParams) }}"
           class="btn btn-primary btn-sm">
            <i class="icon-base ti tabler-download me-1"></i>Télécharger PDF
        </a>
        <a href="{{ route('fnl.paiements.situation-mensuelle-excel', $exportParams) }}"
           class="btn btn-success btn-sm">
            <i class="icon-base ti tabler-file-spreadsheet me-1"></i>Télécharger Excel
        </a>
    </div>
</div>

@if($estGlobal)
    <div class="alert alert-info mb-4">
        État consolidé de tous les postes ({{ strtolower($etatLibelle ?? '') }}).
        Filtres : année {{ $annee }}{{ $mois ? ' · mois '.$nomMois : ' · tous les mois' }}.
    </div>
@endif

<x-vuexy.card title="Prévisualisation" icon="tabler-file-text">
    <div class="mb-3">
        <div class="fw-semibold">{{ $intituleOfficiel }}</div>
        @if($regionLibelle)
            <div class="text-body-secondary">{{ $regionLibelle }}</div>
        @endif
    </div>

    <div class="table-responsive">
        <table class="table table-bordered align-middle" style="font-size: 12px;">
            <thead class="table-light">
                <tr>
                    <th>Libellés</th>
                    <th class="text-center">Montant FCFA</th>
                    <th>Réf de Paiement</th>
                    <th>Observation</th>
                    @if($afficherStatut)
                        <th class="text-center">Statut</th>
                    @endif
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($lignes as $ligne)
                    @if(($ligne['type'] ?? '') === 'section')
                        <tr class="table-info">
                            <td colspan="{{ $colspan }}" class="fw-semibold text-center">{{ $ligne['libelle'] }}</td>
                        </tr>
                    @elseif(($ligne['type'] ?? '') === 'soustotal')
                        <tr class="{{ !empty($ligne['general']) ? 'table-secondary' : 'table-light' }} fw-semibold">
                            <td>{{ $ligne['libelle'] }}</td>
                            <td class="text-center">{{ number_format((float) $ligne['montant'], 0, ',', ' ') }}</td>
                            <td colspan="{{ $colspan - 2 }}"></td>
                        </tr>
                    @else
                        @php $paiementLigne = $ligne['paiement'] ?? null; @endphp
                        <tr>
                            <td>{{ $ligne['libelle'] }}</td>
                            <td class="text-center">
                                @if($ligne['montant'] !== null && $ligne['montant'] !== '')
                                    {{ number_format((float) $ligne['montant'], 0, ',', ' ') }}
                                @else
                                    —
                                @endif
                            </td>
                            <td>{{ $ligne['reference'] ?: '—' }}</td>
                            <td>{{ $ligne['observation'] ?: '—' }}</td>
                            @if($afficherStatut)
                                <td class="text-center">
                                    @if(($ligne['statut'] ?? '') === 'valide')
                                        <span class="badge bg-label-success">{{ $ligne['statut_libelle'] }}</span>
                                    @else
                                        <span class="badge bg-label-warning">{{ $ligne['statut_libelle'] ?? '' }}</span>
                                    @endif
                                </td>
                            @endif
                            <td class="text-end text-nowrap">
                                @if($paiementLigne)
                                    <a href="{{ route('fnl.paiements.show', $paiementLigne) }}" class="btn btn-icon btn-sm btn-text-secondary rounded-pill" title="Voir">
                                        <i class="icon-base ti tabler-eye icon-22px"></i>
                                    </a>
                                    @if(!$estGlobal)
                                        <a href="{{ route('fnl.paiements.edit', $paiementLigne) }}" class="btn btn-icon btn-sm btn-text-primary rounded-pill" title="Éditer">
                                            <i class="icon-base ti tabler-edit icon-22px"></i>
                                        </a>
                                    @endif
                                @elseif(auth()->user()->hasRole('tresorier') && !$estGlobal)
                                    <a href="{{ route('fnl.paiements.create') }}" class="btn btn-icon btn-sm btn-text-primary rounded-pill" title="Saisir">
                                        <i class="icon-base ti tabler-plus icon-22px"></i>
                                    </a>
                                @endif
                            </td>
                        </tr>
                    @endif
                @empty
                    <tr>
                        <td colspan="{{ $colspan }}" class="text-center text-body-secondary py-4">
                            Aucun paiement {{ strtolower($etatLibelle ?? '') }} pour ces filtres.
                        </td>
                    </tr>
                @endforelse
                <tr class="table-secondary fw-semibold">
                    <td>TOTAL</td>
                    <td class="text-center">{{ number_format((float) $totalRetenue, 0, ',', ' ') }}</td>
                    <td colspan="{{ $colspan - 2 }}"></td>
                </tr>
                @if($afficherStatut)
                    <tr>
                        <td class="fst-italic">dont validés</td>
                        <td class="text-center">{{ number_format((float) ($totalValide ?? 0), 0, ',', ' ') }}</td>
                        <td colspan="{{ $colspan - 2 }}"></td>
                    </tr>
                    <tr>
                        <td class="fst-italic">dont soumis</td>
                        <td class="text-center">{{ number_format((float) ($totalSoumis ?? 0), 0, ',', ' ') }}</td>
                        <td colspan="{{ $colspan - 2 }}"></td>
                    </tr>
                @endif
            </tbody>
        </table>
    </div>
</x-vuexy.card>
@endsection
