<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>{{ $etat['titre'] }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 9px; color: #222; }
        h1 { font-size: 14px; margin: 0 0 4px; }
        h2 { font-size: 11px; margin: 0 0 8px; font-weight: normal; }
        h3 { font-size: 11px; margin: 16px 0 6px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
        th, td { border: 1px solid #999; padding: 3px 4px; }
        th { background: #e9ecef; }
        .text-end { text-align: right; }
        .total { background: #dee2e6; font-weight: bold; }
        .marge { background: #fff3cd; font-weight: bold; }
        .titre { background: #f8f9fa; font-weight: bold; text-transform: uppercase; }
        .meta { margin-bottom: 10px; color: #555; }
        .page-break { page-break-before: always; }
    </style>
</head>
<body>
    <div class="meta">{{ $etat['sous_titre'] }}</div>
    <h1>{{ $etat['titre'] }} : {{ strtoupper($etat['mois_libelle']) }} {{ $etat['annee'] }}</h1>
    <h2>
        {{ $etat['programme']->libelle }}
        — ({{ $etat['unite'] }})
        @if($etat['situation_au']) — Situation au {{ $etat['situation_au'] }}@endif
    </h2>

    <table>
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
                        <td class="text-end">{{ number_format($ligne['valeurs'][$col['id']] ?? 0, 1, ',', ' ') }}</td>
                    @endforeach
                    <td class="text-end">{{ number_format($ligne['total'], 1, ',', ' ') }}</td>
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
                <table>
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
                                                {{ number_format((float) ($v ?? 0), 1, ',', ' ') }}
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
