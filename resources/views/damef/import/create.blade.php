@extends('layouts.master')

@section('title', 'Import Excel DAMEF')

@section('content')
<div class="mb-4">
    <a href="{{ route('damef.situations.index') }}" class="btn btn-label-secondary btn-sm mb-2">
        <i class="icon-base ti tabler-arrow-left me-1"></i>Situations
    </a>
    <h4 class="mb-1">Importer un tableau Excel existant</h4>
    <p class="text-body-secondary mb-0">
        Compatible avec « Tableau de suivi du programme.xlsx » (dates en colonnes, rubriques en lignes).
        Les totaux calculés sont ignorés à l’import et recalculés automatiquement.
    </p>
</div>

<x-vuexy.card title="Fichier à importer" icon="tabler-file-upload">
    <form method="POST" action="{{ route('damef.import.preview') }}" enctype="multipart/form-data">
        @csrf
        <div class="row g-3">
            <div class="col-md-4">
                <label class="form-label">Programme cible <span class="text-danger">*</span></label>
                <select name="programme_id" class="form-select" required>
                    <option value="">Choisir…</option>
                    @foreach($programmes as $p)
                        <option value="{{ $p->id }}" @selected(old('programme_id') == $p->id)>{{ $p->libelle }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-5">
                <label class="form-label">Fichier Excel (.xlsx) <span class="text-danger">*</span></label>
                <input type="file" name="fichier" class="form-control" accept=".xlsx,.xls" required>
            </div>
            <div class="col-md-3 d-flex align-items-end">
                <div class="form-check mb-2">
                    <input class="form-check-input" type="checkbox" name="publier" value="1" id="publier" @checked(old('publier'))>
                    <label class="form-check-label" for="publier">Publier automatiquement</label>
                </div>
            </div>
        </div>
        <div class="d-flex flex-wrap gap-2 mt-4">
            <button type="submit" class="btn btn-primary">
                <i class="icon-base ti tabler-eye me-1"></i>Prévisualiser le mapping
            </button>
            <a href="{{ route('damef.situations.index') }}" class="btn btn-label-secondary">Annuler</a>
        </div>
    </form>
</x-vuexy.card>
@endsection
