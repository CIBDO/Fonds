@php
    /** @var \Illuminate\Support\Collection $enfants */
    $liste = $enfants->get($parentId, collect());
@endphp
@foreach($liste as $rubrique)
    @php
        $niveau = $niveaux[$rubrique->id] ?? 0;
        $valeur = $valeurs->get($rubrique->id);
        $calcule = $calc['par_id'][$rubrique->id] ?? 0;
        $padding = 8 + ($niveau * 16);
        $rowClass = match($rubrique->style) {
            'total' => 'table-light fw-semibold',
            'marge' => 'fw-semibold',
            'titre' => 'fw-semibold',
            default => '',
        };
        $montantAffiche = old('montants.'.$rubrique->id);
        if ($montantAffiche === null) {
            $montantAffiche = format_montant_damef($valeur->montant ?? 0);
        }
    @endphp
    <tr class="{{ $rowClass }}" data-rubrique-id="{{ $rubrique->id }}">
        <td style="padding-left: {{ $padding }}px;">
            {{ $rubrique->libelle }}
        </td>
        <td class="text-end" style="width: 180px;">
            @if($rubrique->estSaisissable() && $peutSaisir)
                <input type="text"
                       name="montants[{{ $rubrique->id }}]"
                       value="{{ $montantAffiche }}"
                       class="form-control form-control-sm text-end damef-montant"
                       data-rubrique-id="{{ $rubrique->id }}"
                       inputmode="decimal"
                       autocomplete="off">
            @else
                <span class="damef-calcule" data-rubrique-id="{{ $rubrique->id }}">
                    {{ format_montant_damef($calcule) }}
                </span>
            @endif
        </td>
        <td style="width: 200px;">
            @if($rubrique->estSaisissable() && $peutSaisir)
                <input type="text"
                       name="observations[{{ $rubrique->id }}]"
                       value="{{ old('observations.'.$rubrique->id, $valeur->observation ?? '') }}"
                       class="form-control form-control-sm"
                       placeholder="Observation">
            @else
                <span class="text-body-secondary small">{{ $valeur->observation ?? '' }}</span>
            @endif
        </td>
        <td class="text-nowrap" style="width: 44px;">
            @if($peutSaisir && $rubrique->ajout_enfants_autorise)
                <button type="button"
                        class="btn btn-sm btn-label-secondary"
                        data-bs-toggle="modal"
                        data-bs-target="#modalAjoutLigne"
                        data-parent-id="{{ $rubrique->id }}"
                        data-parent-libelle="{{ $rubrique->libelle }}"
                        title="Ajouter une ligne">
                    <i class="icon-base ti tabler-plus"></i>
                </button>
            @endif
        </td>
    </tr>
    @include('damef.situations._rubrique-rows', ['parentId' => $rubrique->id])
@endforeach
