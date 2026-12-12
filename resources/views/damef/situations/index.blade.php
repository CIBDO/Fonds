@extends('layouts.master')

@section('title', 'Situations DAMEF')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h4 class="mb-1">Situations du plan de trésorerie</h4>
        <p class="text-muted mb-0">Saisie quotidienne DAMEF — programmes paramétrables</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        @if(auth()->user()->peutSaisirDamef())
            <a href="{{ route('damef.import.create') }}" class="btn btn-outline-success">
                <i class="icon-base ti tabler-file-upload me-1"></i>Import Excel
            </a>
            <a href="{{ route('damef.situations.create') }}" class="btn btn-primary">
                <i class="icon-base ti tabler-plus me-1"></i>Nouvelle situation
            </a>
        @endif
    </div>
</div>

<x-vuexy.card title="Filtres" icon="tabler-filter" class="mb-4">
    <form method="GET" class="row g-3 align-items-end">
        <div class="col-md-3">
            <label class="form-label">Programme</label>
            <select name="programme_id" class="form-select">
                <option value="">Tous</option>
                @foreach($programmes as $p)
                    <option value="{{ $p->id }}" @selected(request('programme_id') == $p->id)>{{ $p->libelle }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label">Mois</label>
            <select name="mois" class="form-select">
                <option value="">Tous</option>
                @foreach($moisList as $num => $nom)
                    <option value="{{ $num }}" @selected(request('mois') == $num)>{{ $nom }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label">Année</label>
            <select name="annee" class="form-select">
                <option value="">Toutes</option>
                @foreach($annees as $a)
                    <option value="{{ $a }}" @selected(request('annee') == $a)>{{ $a }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label">Statut</label>
            <select name="statut" class="form-select">
                <option value="">Tous</option>
                <option value="brouillon" @selected(request('statut') === 'brouillon')>Brouillon</option>
                <option value="publie" @selected(request('statut') === 'publie')>Publié</option>
            </select>
        </div>
        <div class="col-md-auto">
            <button class="btn btn-primary" type="submit"><i class="icon-base ti tabler-filter me-1"></i>Filtrer</button>
        </div>
    </form>
</x-vuexy.card>

<x-vuexy.card title="Liste des situations" icon="tabler-calendar">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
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
                @forelse($situations as $s)
                    <tr>
                        <td class="fw-semibold">{{ $s->date_situation->format('d/m/Y') }}</td>
                        <td><span class="badge bg-label-{{ $s->programme->couleur ?? 'secondary' }}">{{ $s->programme->libelle }}</span></td>
                        <td>{{ $moisList[$s->mois] ?? $s->mois }} {{ $s->annee }}</td>
                        <td>
                            @if($s->estPubliee())
                                <span class="badge bg-label-success">Publié</span>
                            @else
                                <span class="badge bg-label-warning">Brouillon</span>
                            @endif
                        </td>
                        <td>{{ $s->saisiPar->name ?? '—' }}</td>
                        <td class="text-end text-nowrap">
                            <a href="{{ route('damef.situations.edit', $s) }}" class="btn btn-sm btn-outline-primary">
                                <i class="icon-base ti tabler-edit"></i>
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center py-5">
                            <p class="text-muted mb-3">Aucune situation pour ces filtres.</p>
                            @if(auth()->user()->peutSaisirDamef())
                                <a href="{{ route('damef.situations.create') }}" class="btn btn-primary btn-sm">Créer la situation du jour</a>
                            @endif
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-3">{{ $situations->links() }}</div>
</x-vuexy.card>
@endsection
