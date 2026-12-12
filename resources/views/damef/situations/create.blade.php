@extends('layouts.master')

@section('title', 'Nouvelle situation DAMEF')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <a href="{{ route('damef.situations.index') }}" class="btn btn-label-secondary btn-sm mb-2">
            <i class="icon-base ti tabler-arrow-left me-1"></i>Retour
        </a>
        <h4 class="mb-1">Nouvelle situation</h4>
        <p class="text-body-secondary mb-0">Programme et date de situation</p>
    </div>
</div>

<x-vuexy.card title="Paramètres" icon="tabler-calendar-plus">
    <form method="POST" action="{{ route('damef.situations.store') }}">
        @csrf
        <div class="row g-3">
            <div class="col-md-4">
                <label class="form-label">Programme <span class="text-danger">*</span></label>
                <select name="programme_id" class="form-select @error('programme_id') is-invalid @enderror" required>
                    <option value="">Sélectionner…</option>
                    @foreach($programmes as $p)
                        <option value="{{ $p->id }}" @selected(old('programme_id') == $p->id)>{{ $p->libelle }}</option>
                    @endforeach
                </select>
                @error('programme_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-4">
                <label class="form-label">Date de situation <span class="text-danger">*</span></label>
                <input type="date" name="date_situation" value="{{ old('date_situation', date('Y-m-d')) }}"
                       class="form-control @error('date_situation') is-invalid @enderror" required>
                @error('date_situation')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-12">
                <label class="form-label">Observation générale</label>
                <textarea name="observation_generale" rows="3" class="form-control">{{ old('observation_generale') }}</textarea>
            </div>
        </div>
        <div class="d-flex flex-wrap gap-2 mt-4">
            <button type="submit" class="btn btn-primary">
                <i class="icon-base ti tabler-check me-1"></i>Créer et saisir
            </button>
            <a href="{{ route('damef.situations.index') }}" class="btn btn-label-secondary">Annuler</a>
        </div>
    </form>
</x-vuexy.card>
@endsection
