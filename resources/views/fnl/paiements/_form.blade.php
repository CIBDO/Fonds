@php
    $valeur = function (string $champ, $defaut = null) use ($paiement) {
        return old($champ, $paiement?->$champ ?? $defaut);
    };
    $posteCourant = $poste ?? $posteUser ?? $paiement?->poste;
    $cibles = $cibles ?? collect([$posteCourant])->filter();
    $posteIdSelectionne = (int) $valeur('poste_id', $paiement?->poste_id ?? $posteCourant?->id);
@endphp

<div class="row g-3">
    @if($cibles->count() > 1)
    <div class="col-md-6">
        <label class="form-label">Entité (TR / RP) <span class="text-danger">*</span></label>
        <select name="poste_id" id="fnl_poste_id" class="form-select" required>
            @foreach($cibles as $cible)
                <option value="{{ $cible->id }}" {{ $posteIdSelectionne === (int) $cible->id ? 'selected' : '' }}>
                    {{ $cible->libelleAffiche() }}
                    @if($cible->isRp()) (RP) @endif
                </option>
            @endforeach
        </select>
        <small class="text-body-secondary">Le poste supérieur peut saisir au nom d'une RP non encore renseignée.</small>
    </div>
    @else
        <input type="hidden" name="poste_id" value="{{ $cibles->first()?->id ?? $posteCourant?->id }}">
        <div class="col-md-6">
            <label class="form-label">Entité</label>
            <input type="text" class="form-control" value="{{ ($cibles->first() ?? $posteCourant)?->libelleAffiche() }}" readonly>
        </div>
    @endif

    <div class="col-md-4">
        <label class="form-label">Mois <span class="text-danger">*</span></label>
        <select name="mois" class="form-select" required>
            @foreach($moisList as $moisNum => $moisNom)
                <option value="{{ $moisNum }}" {{ (int) $valeur('mois', date('n')) === (int) $moisNum ? 'selected' : '' }}>{{ $moisNom }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-4">
        <label class="form-label">Année <span class="text-danger">*</span></label>
        <select name="annee" class="form-select" required>
            @foreach($annees as $anneeOption)
                <option value="{{ $anneeOption }}" {{ (int) $valeur('annee', date('Y')) === (int) $anneeOption ? 'selected' : '' }}>{{ $anneeOption }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-4">
        <label class="form-label">Date de paiement</label>
        <input type="date" name="date_paiement" class="form-control" value="{{ $valeur('date_paiement') ? \Illuminate\Support\Carbon::parse($valeur('date_paiement'))->format('Y-m-d') : '' }}">
    </div>
    <div class="col-md-6">
        <label class="form-label">Retenue FNL <span class="text-danger">*</span></label>
        @php
            $retenueRaw = $valeur('retenue_fnl', $paiement?->retenue_fnl);
            $retenueBrute = str_replace(["\u{00A0}", ' '], '', (string) ($retenueRaw ?? ''));
            $retenueBrute = str_replace(',', '.', $retenueBrute);
            $retenueAffichee = ($retenueBrute !== '' && is_numeric($retenueBrute))
                ? number_format((float) $retenueBrute, fmod((float) $retenueBrute, 1) == 0.0 ? 0 : 2, ',', ' ')
                : '';
        @endphp
        <input type="text" name="retenue_fnl" id="retenue_fnl" class="form-control" inputmode="decimal" required value="{{ $retenueAffichee }}" autocomplete="off" placeholder="Montant à saisir">
        <small class="text-body-secondary">Plusieurs paiements sont autorisés pour le même mois (virements partiels). L’état mensuel reconstitue le total.</small>
    </div>
    <div class="col-md-6">
        <label class="form-label">Référence de paiement</label>
        <input type="text" name="reference_paiement" class="form-control" value="{{ $valeur('reference_paiement') }}" placeholder="Ex. CH-1250529 BDM">
    </div>
    <div class="col-md-6">
        <label class="form-label">Preuve de paiement</label>
        <input type="file" name="preuve_paiement" class="form-control" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx">
        @if($paiement?->preuve_paiement)
            <small class="text-body-secondary">Un fichier est déjà joint. Un nouveau fichier le remplace.</small>
        @endif
    </div>
    <div class="col-12">
        <label class="form-label">Observation</label>
        <textarea name="observation" class="form-control" rows="3">{{ $valeur('observation') }}</textarea>
    </div>
</div>

@push('scripts')
<script>
(function () {
    const input = document.getElementById('retenue_fnl');
    const form = input ? input.closest('form') : null;

    function formatMontant(valeur) {
        const brut = String(valeur).replace(/\s/g, '').replace(',', '.');
        if (brut === '' || brut === '.') return '';
        const negatif = brut.startsWith('-') ? '-' : '';
        const corps = negatif ? brut.slice(1) : brut;
        const morceaux = corps.split('.');
        const entier = (morceaux[0] || '').replace(/\D/g, '');
        const groupe = entier.replace(/\B(?=(\d{3})+(?!\d))/g, ' ');
        if (morceaux.length > 1) {
            return negatif + groupe + ',' + morceaux[1].replace(/\D/g, '').slice(0, 2);
        }
        return negatif + groupe;
    }

    // Empêche l'envoi involontaire via Entrée (le formulaire est souvent déjà « valide »
    // avec mois/année préremplis — Entrée dans un champ déclenche le bouton submit).
    if (form) {
        form.addEventListener('keydown', function (e) {
            if (e.key !== 'Enter') return;
            const tag = (e.target && e.target.tagName) ? e.target.tagName.toLowerCase() : '';
            if (tag === 'textarea') return;
            e.preventDefault();
        });
    }

    if (!input) return;

    input.addEventListener('input', function () {
        const debut = this.selectionStart;
        const avant = this.value.length;
        this.value = formatMontant(this.value);
        const delta = this.value.length - avant;
        const pos = Math.max(0, (debut || 0) + delta);
        this.setSelectionRange(pos, pos);
    });
})();
</script>
@endpush
