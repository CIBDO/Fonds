@extends('layouts.master')

@section('title', 'Retenues FNL non versées')

@section('content')
@php
    $exportParams = array_filter([
        'date_debut' => $dateDebut,
        'date_fin' => $dateFin,
        'poste_id' => request('poste_id'),
    ], fn ($v) => $v !== null && $v !== '');
@endphp

<x-vuexy.page-header
    title="Retenues FNL non versées"
    subtitle="Postes et recettes-perceptions sans versement soumis ou validé sur la période"
>
    <x-slot:actions>
        <a href="{{ route('fnl.paiements.index') }}" class="btn btn-label-secondary btn-sm">
            <i class="icon-base ti tabler-arrow-left me-1"></i>Paiements FNL
        </a>
        <a href="{{ route('fnl.paiements.retenues-non-versees-pdf', $exportParams) }}" class="btn btn-primary btn-sm" target="_blank">
            <i class="icon-base ti tabler-printer me-1"></i>PDF
        </a>
        <a href="{{ route('fnl.paiements.retenues-non-versees-excel', $exportParams) }}" class="btn btn-success btn-sm">
            <i class="icon-base ti tabler-file-spreadsheet me-1"></i>Excel
        </a>
    </x-slot:actions>
</x-vuexy.page-header>

<x-vuexy.card title="Filtres" icon="tabler-filter" class="mb-4">
    <form method="GET" action="{{ route('fnl.paiements.retenues-non-versees') }}" class="row g-3 align-items-end">
        <div class="col-lg-3 col-md-6">
            <label class="form-label" for="date_debut">Du <span class="text-danger">*</span></label>
            <input type="date" name="date_debut" id="date_debut" class="form-control @error('date_debut') is-invalid @enderror"
                   value="{{ old('date_debut', $dateDebut) }}" required>
            @error('date_debut')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>
        <div class="col-lg-3 col-md-6">
            <label class="form-label" for="date_fin">Au <span class="text-danger">*</span></label>
            <input type="date" name="date_fin" id="date_fin" class="form-control @error('date_fin') is-invalid @enderror"
                   value="{{ old('date_fin', $dateFin) }}" required>
            @error('date_fin')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>
        <div class="col-lg-4 col-md-8">
            <label class="form-label" for="poste_id">Poste / RP</label>
            <select name="poste_id" id="poste_id" class="form-select @error('poste_id') is-invalid @enderror">
                <option value="">Tous les postes</option>
                @foreach($postes as $poste)
                    <option value="{{ $poste->id }}" {{ (string) request('poste_id') === (string) $poste->id ? 'selected' : '' }}>
                        {{ $poste->libelleAffiche() }}@if($poste->isRp() && $poste->parent) — {{ $poste->parent->nom }}@endif
                    </option>
                @endforeach
            </select>
            @error('poste_id')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>
        <div class="col-lg-auto">
            <button type="submit" class="btn btn-primary text-nowrap">
                <i class="icon-base ti tabler-filter me-1"></i>Afficher
            </button>
        </div>
        {{-- <div class="col-12">
            <div class="text-body-secondary small">
                Chaque date est rattachée au mois correspondant.
                Un poste est à jour s’il a au moins un paiement soumis ou validé pour chaque mois de {{ $dateDebutAffiche }} à {{ $dateFinAffiche }}.
                Un paiement rejeté reste un défaut de versement.
                Par défaut, la période va du 1er janvier à la fin du mois précédent.
                @if($posteFiltre && $posteFiltre->isSuperieur())
                    Le filtre sur un poste supérieur inclut ses recettes-perceptions.
                @endif
            </div>
        </div> --}}
    </form>
</x-vuexy.card>

<div class="row g-3 mb-4">
    <div class="col-md-3">
        <div class="card bg-label-danger text-center p-3 h-100">
            <div class="h3 mb-1">{{ $nbDefaut }}</div>
            <small>Poste(s) en défaut</small>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card bg-label-success text-center p-3 h-100">
            <div class="h3 mb-1">{{ $nbAJour }}</div>
            <small>Poste(s) à jour</small>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card bg-label-warning text-center p-3 h-100">
            <div class="h3 mb-1">{{ $nbMoisManquants }}</div>
            <small>Paiements mensuels non envoyés</small>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card bg-label-primary text-center p-3 h-100">
            <div class="h3 mb-1">{{ $nbMoisCouverts }}</div>
            <small>Mois contrôlé(s)</small>
        </div>
    </div>
</div>

<x-vuexy.card title="Postes n'ayant pas versé" icon="tabler-alert-triangle">
    <x-slot:header>
        <span class="badge bg-label-primary">{{ $periodeLibelle }}</span>
    </x-slot:header>

    <div class="mb-3 text-body-secondary small">
        Mois contrôlés : {{ $moisCouvertsLibelle }}.
        {{ $nbAttendus }} poste(s) attendu(s)
        @if($posteFiltre)
            — filtre {{ $posteFiltre->libelleAffiche() }}
        @endif
        .
        @if($nbAucun || $nbPartiel || $nbRejete)
            Détail : {{ $nbAucun }} sans aucun versement,
            {{ $nbPartiel }} partiel(s),
            {{ $nbRejete }} avec paiement rejeté.
        @endif
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead class="table-light">
                <tr>
                    <th>Poste / RP</th>
                    <th>Type</th>
                    <th>Paiements mensuels non envoyés</th>
                    <th class="text-center">Nb</th>
                    <th>Situation</th>
                </tr>
            </thead>
            <tbody>
                @forelse($lignes as $ligne)
                    @if(($ligne['type'] ?? '') === 'section')
                        <tr class="table-info">
                            <td colspan="5" class="fw-semibold text-center">{{ $ligne['libelle'] }}</td>
                        </tr>
                    @else
                        <tr>
                            <td class="fw-medium">
                                {{ $ligne['libelle'] }}
                                @if(!empty($ligne['est_rp']))
                                    <span class="badge bg-label-info ms-1">RP</span>
                                @endif
                            </td>
                            <td>{{ !empty($ligne['est_rp']) ? 'Recette-Perception' : 'Poste supérieur' }}</td>
                            <td>
                                @foreach($ligne['mois_manquants'] as $moisManquant)
                                    <span class="badge {{ !empty($moisManquant['rejete']) ? 'bg-label-danger' : 'bg-label-warning' }} me-1 mb-1"
                                          @if(!empty($moisManquant['motif_rejet'])) title="{{ $moisManquant['motif_rejet'] }}" @endif>
                                        {{ $moisManquant['libelle'] }}
                                        @if(!empty($moisManquant['rejete']))
                                            · rejeté
                                        @endif
                                    </span>
                                @endforeach
                            </td>
                            <td class="text-center">{{ $ligne['nb_manquants'] }} / {{ $ligne['nb_attendus'] }}</td>
                            <td>
                                @if($ligne['situation'] === 'aucun')
                                    <span class="badge bg-label-danger">{{ $ligne['situation_libelle'] }}</span>
                                @elseif($ligne['situation'] === 'rejete')
                                    <span class="badge bg-label-danger">{{ $ligne['situation_libelle'] }}</span>
                                @else
                                    <span class="badge bg-label-warning">{{ $ligne['situation_libelle'] }}</span>
                                @endif
                            </td>
                        </tr>
                    @endif
                @empty
                    <tr>
                        <td colspan="5" class="text-center text-body-secondary py-4">
                            Tous les postes ont versé la retenue FNL pour les mois contrôlés.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</x-vuexy.card>
@endsection
