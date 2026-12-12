<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>{{ $etat['titre'] }}</title>
    <style>
        @page { margin: 12mm 10mm; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #000; margin: 0; }

        .header { width: 100%; margin-bottom: 18px; }
        .header-table { width: 100%; border-collapse: collapse; }
        .header-table td { border: none; vertical-align: top; padding: 0; }
        .header-left { width: 50%; text-align: left; }
        .header-right { width: 50%; text-align: right; }
        .hdr-title { font-weight: bold; font-size: 13.5px; line-height: 1.35; text-transform: uppercase; }
        .hdr-line {
            display: block;
            width: 110px;
            border-bottom: 1px solid #000;
            margin: 4px 0 6px 32px;
        }
        .hdr-sub { font-size: 13.5px; font-weight: bold; line-height: 1.35; text-transform: uppercase; }
        .hdr-motto { font-size: 13.5px; font-weight: bold; margin-top: 2px; }

        .main-title {
            text-align: center;
            font-size: 12px;
            font-weight: bold;
            text-decoration: underline;
            margin: 8px 0 4px;
            text-transform: uppercase;
        }
        .meta {
            text-align: center;
            font-size: 10px;
            margin-bottom: 12px;
            line-height: 1.4;
        }

        table.data { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
        table.data th, table.data td { border: 1px solid #333; padding: 3px 4px; }
        table.data th { background: #e9ecef; font-weight: bold; }
        .text-end { text-align: right; }
        .total { background: #dee2e6; font-weight: bold; }
        .marge { background: #fff3cd; font-weight: bold; }
        .titre { background: #f8f9fa; font-weight: bold; text-transform: uppercase; }
        .page-break { page-break-before: always; }
        h3 { font-size: 11px; margin: 16px 0 6px; }
    </style>
</head>
<body>
    <div class="header">
        <table class="header-table">
            <tr>
                <td class="header-left">
                    <div class="hdr-title">MINISTERE DE L'ECONOMIE</div>
                    <div class="hdr-title" style="padding-left: 36px;">ET DES FINANCES</div>
                    <span class="hdr-line">&nbsp;</span>
                    <div class="hdr-sub">DIRECTION GENERALE DU TRESOR</div>
                    <div class="hdr-sub">ET DE LA COMPTABILITE PUBLIQUE</div>
                </td>
                <td class="header-right">
                    <div class="hdr-title">REPUBLIQUE DU MALI</div>
                    <div class="hdr-motto">Un Peuple – Un But – Une Foi</div>
                </td>
            </tr>
        </table>
    </div>

    <div class="main-title">{{ $etat['titre'] }}</div>
    <div class="meta">
        {{ $etat['programme']->libelle }} — ({{ $etat['unite'] }})<br>
        {{ $etat['periode_libelle'] }}
        @if($etat['situation_au']) — Situation au {{ $etat['situation_au'] }}@endif
    </div>

    <table class="data">
        <thead>
            <tr>
                <th>Rubriques</th>
                @foreach($etat['colonnes'] as $col)
                    <th class="text-end">{{ $col['label'] }}</th>
                @endforeach
                <th class="text-end">Total</th>
                <th>Observations</th>
            </tr>
        </thead>
        <tbody>
            @foreach($etat['lignes'] as $ligne)
                <tr class="{{ $ligne['style'] }}">
                    <td style="padding-left: {{ 4 + ($ligne['niveau'] * 8) }}px;">{{ $ligne['libelle'] }}</td>
                    @foreach($etat['colonnes'] as $col)
                        <td class="text-end">{{ format_montant_damef($ligne['valeurs'][$col['id']] ?? 0) }}</td>
                    @endforeach
                    <td class="text-end">{{ format_montant_damef($ligne['total']) }}</td>
                    <td>{{ $ligne['observation'] }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    @foreach($etat['annexes_export'] ?? [] as $i => $annexe)
        <div class="{{ $i === 0 ? 'page-break' : '' }}">
            <h3>{{ $annexe['type']->libelle }}</h3>
            @if(empty($annexe['lignes']))
                <p>Aucune ligne.</p>
            @else
                <table class="data">
                    <thead>
                        <tr>
                            <th>Désignation</th>
                            @foreach($etat['colonnes'] as $col)
                                @foreach($annexe['colonnes'] as $acol)
                                    <th class="text-end">{{ $col['label'] }}<br>{{ $acol->libelle }}</th>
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
                                                {{ format_montant_damef((float) ($v ?? 0)) }}
                                            @endif
                                        </td>
                                    @endforeach
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>
    @endforeach
</body>
</html>
