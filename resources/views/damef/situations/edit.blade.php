@extends('layouts.master')

@section('title', 'Saisie situation DAMEF')

@section('content')
@php
    $resumeCodes = ['A', 'B', 'C', 'SOLDE_ARB', 'ECART'];
    $resume = [];
    foreach ($rubriques as $r) {
        if (in_array($r->code, $resumeCodes, true)) {
            $resume[$r->code] = [
                'libelle' => $r->libelle,
                'montant' => $calc['par_id'][$r->id] ?? 0,
                'id' => $r->id,
            ];
        }
    }
    $libellesCourts = [
        'A' => 'Encaissements',
        'B' => 'Dépenses',
        'C' => 'Solde C',
        'SOLDE_ARB' => 'Solde à arbitrer',
        'ECART' => 'Écart',
    ];
@endphp

<div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
    <div>
        <a href="{{ route('damef.situations.index') }}" class="btn btn-label-secondary btn-sm mb-2">
            <i class="icon-base ti tabler-arrow-left me-1"></i>Liste
        </a>
        <h4 class="mb-1">
            {{ $situation->programme->libelle }}
            <span class="badge bg-label-{{ $situation->estPubliee() ? 'success' : 'secondary' }}">
                {{ $situation->estPubliee() ? 'Publié' : 'Brouillon' }}
            </span>
        </h4>
        <p class="text-body-secondary mb-0">Situation au {{ $situation->date_situation->format('d/m/Y') }}</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        @if(auth()->user()->peutPublierDamef())
            @if($situation->estBrouillon())
                <form method="POST" action="{{ route('damef.situations.publier', $situation) }}">
                    @csrf
                    <button class="btn btn-primary" type="submit">Publier</button>
                </form>
            @else
                <form method="POST" action="{{ route('damef.situations.depublier', $situation) }}">
                    @csrf
                    <button class="btn btn-label-secondary" type="submit">Dépublier</button>
                </form>
            @endif
        @endif
        @if($peutSaisir)
            <button type="submit" form="formSituation" class="btn btn-primary">Enregistrer</button>
        @endif
    </div>
</div>

{{-- Résumé collant --}}
<div class="card mb-3 sticky-top" style="top: 4rem; z-index: 10;">
    <div class="card-body py-3">
        <div class="row row-cols-2 row-cols-md-5 g-3">
            @foreach($resume as $code => $item)
                <div class="col">
                    <div class="text-body-secondary small mb-1">{{ $libellesCourts[$code] ?? $item['libelle'] }}</div>
                    <div class="fw-semibold damef-calcule" data-rubrique-id="{{ $item['id'] }}">
                        {{ format_montant_damef($item['montant']) }}
                    </div>
                </div>
            @endforeach
        </div>
        <div id="damefAutosaveStatus" class="small text-body-secondary text-end mt-2"></div>
    </div>
</div>

<form id="formSituation" method="POST" action="{{ route('damef.situations.update', $situation) }}">
    @csrf
    @method('PUT')

    <x-vuexy.card title="Observation générale" icon="tabler-notes" class="mb-3">
        <textarea name="observation_generale" class="form-control" rows="2" @disabled(!$peutSaisir)>{{ old('observation_generale', $situation->observation_generale) }}</textarea>
    </x-vuexy.card>

    <ul class="nav nav-tabs mb-3 flex-nowrap overflow-auto" role="tablist">
        <li class="nav-item">
            <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tab-plan" type="button">Plan de trésorerie</button>
        </li>
        @foreach($annexesTypes as $type)
            <li class="nav-item">
                <button class="nav-link text-nowrap" data-bs-toggle="tab" data-bs-target="#tab-annexe-{{ $type->id }}" type="button">{{ $type->libelle }}</button>
            </li>
        @endforeach
    </ul>

    <div class="tab-content">
        <div class="tab-pane fade show active" id="tab-plan">
            <x-vuexy.card title="Rubriques" icon="tabler-list">
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Rubrique</th>
                                <th class="text-end" style="width:180px;">Montant</th>
                                <th style="width:200px;">Observation</th>
                                <th style="width:44px;"></th>
                            </tr>
                        </thead>
                        <tbody>
                            @include('damef.situations._rubrique-rows', ['parentId' => null])
                        </tbody>
                    </table>
                </div>
            </x-vuexy.card>
        </div>

        @foreach($annexesTypes as $type)
            @php $lignes = $situation->annexesLignes->where('annexe_type_id', $type->id)->values(); @endphp
            <div class="tab-pane fade" id="tab-annexe-{{ $type->id }}">
                <x-vuexy.card :title="$type->libelle" icon="tabler-paperclip">
                    <div class="table-responsive">
                        <table class="table table-sm align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th>Désignation</th>
                                    @foreach($type->colonnes as $col)
                                        <th class="{{ $col->type_donnee !== 'texte' ? 'text-end' : '' }}">{{ $col->libelle }}</th>
                                    @endforeach
                                    @if($peutSaisir)<th></th>@endif
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($lignes as $ligne)
                                    @php $vals = $ligne->valeurs->keyBy('colonne_id'); @endphp
                                    <tr>
                                        <td>{{ $ligne->libelleAffiche() }}</td>
                                        @foreach($type->colonnes as $col)
                                            <td class="{{ $col->type_donnee !== 'texte' ? 'text-end' : '' }}">
                                                @if($col->type_donnee === 'calcul')
                                                    {{ format_montant_damef($annexesCalculees[$ligne->id][$col->code] ?? 0) }}
                                                @elseif($peutSaisir)
                                                    @if($col->type_donnee === 'texte')
                                                        <input type="text" class="form-control form-control-sm"
                                                               name="annexes[{{ $ligne->id }}][{{ $col->id }}]"
                                                               value="{{ $vals->get($col->id)->valeur_texte ?? '' }}">
                                                    @else
                                                        <input type="text"
                                                               class="form-control form-control-sm text-end damef-montant"
                                                               name="annexes[{{ $ligne->id }}][{{ $col->id }}]"
                                                               value="{{ format_montant_damef($vals->get($col->id)->valeur_nombre ?? 0) }}"
                                                               inputmode="decimal"
                                                               autocomplete="off">
                                                    @endif
                                                @else
                                                    @if($col->type_donnee === 'texte')
                                                        {{ $vals->get($col->id)->valeur_texte ?? '' }}
                                                    @else
                                                        {{ format_montant_damef($vals->get($col->id)->valeur_nombre ?? 0) }}
                                                    @endif
                                                @endif
                                            </td>
                                        @endforeach
                                        @if($peutSaisir)
                                            <td>
                                                <button type="submit"
                                                        class="btn btn-sm btn-label-secondary"
                                                        form="formDeleteAnnexe{{ $ligne->id }}"
                                                        onclick="return confirm('Supprimer cette ligne ?')">
                                                    <i class="icon-base ti tabler-trash"></i>
                                                </button>
                                            </td>
                                        @endif
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="{{ 2 + $type->colonnes->count() }}" class="text-center text-body-secondary py-4">
                                            Aucune ligne.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </x-vuexy.card>
            </div>
        @endforeach
    </div>
</form>

@if($peutSaisir)
    @foreach($annexesTypes as $type)
        <div class="mt-3">
            @if($type->mode === 'lignes_libres')
                <form method="POST" action="{{ route('damef.situations.annexes.store', $situation) }}" class="row g-2 align-items-end d-none" data-annexe-add="{{ $type->id }}">
                    @csrf
                    <input type="hidden" name="annexe_type_id" value="{{ $type->id }}">
                    <div class="col-md-8">
                        <label class="form-label">Nouvelle désignation ({{ $type->libelle }})</label>
                        <input type="text" name="libelle_libre" class="form-control" required>
                    </div>
                    <div class="col-md-4">
                        <button class="btn btn-label-secondary w-100" type="submit">Ajouter une ligne</button>
                    </div>
                </form>
            @else
                <form method="POST" action="{{ route('damef.situations.annexes.store', $situation) }}" class="row g-2 align-items-end d-none" data-annexe-add="{{ $type->id }}">
                    @csrf
                    <input type="hidden" name="annexe_type_id" value="{{ $type->id }}">
                    <div class="col-md-8">
                        <label class="form-label">Ajouter ({{ $type->libelle }})</label>
                        <select name="catalogue_id" class="form-select" required>
                            <option value="">Choisir…</option>
                            @foreach($type->catalogue as $cat)
                                <option value="{{ $cat->id }}">{{ $cat->libelle }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <button class="btn btn-label-secondary w-100" type="submit">Ajouter</button>
                    </div>
                </form>
            @endif
        </div>
        @foreach($situation->annexesLignes->where('annexe_type_id', $type->id) as $ligne)
            <form id="formDeleteAnnexe{{ $ligne->id }}" method="POST" action="{{ route('damef.situations.annexes.destroy', [$situation, $ligne]) }}" class="d-none">
                @csrf
                @method('DELETE')
            </form>
        @endforeach
    @endforeach

    <div class="modal fade" id="modalAjoutLigne" tabindex="-1">
        <div class="modal-dialog">
            <form method="POST" action="{{ route('damef.situations.lignes.store', $situation) }}" class="modal-content">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title">Ajouter une ligne sous <span id="modalParentLibelle"></span></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="parent_id" id="modalParentId">
                    <div class="mb-3">
                        <label class="form-label">Libellé</label>
                        <input type="text" name="libelle" class="form-control" required>
                    </div>
                    <div class="mb-0">
                        <label class="form-label">Montant initial</label>
                        <input type="text" name="montant" class="form-control damef-montant" value="0" inputmode="decimal" autocomplete="off">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">Annuler</button>
                    <button type="submit" class="btn btn-primary">Ajouter</button>
                </div>
            </form>
        </div>
    </div>
@endif
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    function parseMontant(val) {
        if (val === null || val === undefined) return 0;
        let s = String(val).trim().replace(/\u00a0/g, ' ').replace(/\s/g, '');
        if (!s) return 0;
        if (s.includes(',') && s.includes('.')) {
            if (s.lastIndexOf(',') > s.lastIndexOf('.')) {
                s = s.replace(/\./g, '').replace(',', '.');
            } else {
                s = s.replace(/,/g, '');
            }
        } else if (s.includes(',')) {
            s = s.replace(',', '.');
        }
        const n = parseFloat(s);
        return Number.isFinite(n) ? n : 0;
    }

    function formatMontant(n) {
        n = Number(n) || 0;
        const hasDec = Math.abs(n - Math.round(n)) > 1e-9;
        return new Intl.NumberFormat('fr-FR', {
            minimumFractionDigits: 0,
            maximumFractionDigits: hasDec ? 3 : 0
        }).format(n);
    }

    function formaterChamp(input) {
        const raw = input.value;
        // Conserver la virgule en cours de frappe (ex. "12,")
        if (/[.,]$/.test(raw.replace(/\s/g, ''))) {
            return;
        }
        const n = parseMontant(raw);
        if (raw.trim() === '') {
            input.value = '';
            return;
        }
        input.value = formatMontant(n);
    }

    document.querySelectorAll('.damef-montant').forEach((input) => {
        input.addEventListener('blur', () => formaterChamp(input));
        input.addEventListener('focus', () => {
            // laisser l'utilisateur éditer librement
        });
    });

    const modal = document.getElementById('modalAjoutLigne');
    if (modal) {
        modal.addEventListener('show.bs.modal', function (event) {
            const btn = event.relatedTarget;
            document.getElementById('modalParentId').value = btn.getAttribute('data-parent-id');
            document.getElementById('modalParentLibelle').textContent = btn.getAttribute('data-parent-libelle');
        });
    }

    function syncAnnexeAddForms() {
        document.querySelectorAll('[data-annexe-add]').forEach(f => f.classList.add('d-none'));
        const activePane = document.querySelector('.tab-pane.active[id^="tab-annexe-"]');
        if (!activePane) return;
        const id = activePane.id.replace('tab-annexe-', '');
        const formAdd = document.querySelector('[data-annexe-add="' + id + '"]');
        if (formAdd) {
            formAdd.classList.remove('d-none');
            const card = activePane.querySelector('.card-body, .card');
            if (card) card.prepend(formAdd);
        }
    }
    document.querySelectorAll('[data-bs-toggle="tab"]').forEach(btn => {
        btn.addEventListener('shown.bs.tab', syncAnnexeAddForms);
    });
    syncAnnexeAddForms();

    @if($peutSaisir)
    const form = document.getElementById('formSituation');
    const statusEl = document.getElementById('damefAutosaveStatus');
    let timer = null;

    function buildFormData() {
        const fd = new FormData(form);
        // Normaliser les montants formatés avant envoi
        form.querySelectorAll('.damef-montant').forEach((input) => {
            if (!input.name) return;
            fd.set(input.name, String(parseMontant(input.value)));
        });
        fd.append('_method', 'PUT');
        return fd;
    }

    function autosave() {
        statusEl.textContent = 'Enregistrement…';
        fetch(form.action, {
            method: 'POST',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
            },
            body: buildFormData()
        }).then(r => r.json()).then(data => {
            if (data.montants) {
                document.querySelectorAll('.damef-calcule').forEach(el => {
                    const id = el.getAttribute('data-rubrique-id');
                    if (data.montants[id] !== undefined) {
                        el.textContent = formatMontant(data.montants[id]);
                    }
                });
            }
            statusEl.textContent = 'Enregistré à ' + new Date().toLocaleTimeString('fr-FR');
        }).catch(() => {
            statusEl.textContent = 'Échec de l’enregistrement';
        });
    }

    form.addEventListener('submit', function () {
        form.querySelectorAll('.damef-montant').forEach((input) => {
            input.value = String(parseMontant(input.value));
        });
    });

    form.querySelectorAll('.damef-montant, textarea[name="observation_generale"], input[name^="annexes"]').forEach(el => {
        el.addEventListener('change', () => {
            if (el.classList.contains('damef-montant')) formaterChamp(el);
            clearTimeout(timer);
            timer = setTimeout(autosave, 600);
        });
        el.addEventListener('input', () => {
            clearTimeout(timer);
            timer = setTimeout(autosave, 1200);
        });
    });
    @endif
});
</script>
@endpush
