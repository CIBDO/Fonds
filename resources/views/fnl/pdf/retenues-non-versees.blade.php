<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Retenues FNL non versées {{ $periodeLibelle }}</title>
    <style>
        @page {
            size: A4 landscape;
            margin: 8mm;
        }

        body {
            font-family: DejaVu Sans, Arial, sans-serif;
            margin: 0;
            padding: 4px;
            font-size: 12px;
            line-height: 1.25;
            color: #000;
        }

        .header { margin-bottom: 10px; }
        .header-left { float: left; width: 45%; text-align: left; }
        .header-right { float: right; width: 45%; text-align: right; }
        .clearfix::after { content: ""; display: table; clear: both; }

        .title { font-weight: bold; font-size: 13px; margin: 1px 0; }
        .subtitle { font-size: 13px; margin: 1px 0; }
        .stars { font-size: 9px; margin: 2px 0; }

        .main-title {
            font-size: 15px;
            font-weight: bold;
            text-decoration: underline;
            margin: 10px 0 4px 0;
            text-align: center;
            text-transform: uppercase;
        }

        .etat-titre {
            font-size: 14px;
            font-weight: bold;
            text-align: center;
            margin: 0 0 6px 0;
        }

        .region {
            font-size: 12px;
            font-weight: bold;
            text-align: center;
            margin-bottom: 4px;
        }

        .note {
            font-size: 11px;
            font-style: italic;
            text-align: center;
            margin: 2px 0 8px;
            color: #666;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin: 6px 0 8px;
            font-size: 12px;
        }

        th, td {
            border: 1px solid #000;
            padding: 4px 6px;
            text-align: center;
            vertical-align: middle;
            word-wrap: break-word;
        }

        th {
            background-color: #f0f0f0;
            font-weight: bold;
            font-size: 12px;
        }

        .text-left { text-align: left; }

        .section-row td {
            background-color: #cfe8f3;
            font-weight: bold;
            text-align: center;
        }

        .total-row {
            background-color: #f5f5f5;
            font-weight: bold;
        }

        .signature-block {
            page-break-inside: avoid;
            break-inside: avoid;
            margin-top: 14px;
            margin-right: 80px;
            text-align: right;
        }

        .date-signature { font-size: 12px; margin-bottom: 28px; }
        .agent-signature { font-size: 12px; font-weight: bold; }
    </style>
</head>
<body>
    <div class="header clearfix">
        <div class="header-left">
            <div class="title">MINISTÈRE DE L'ÉCONOMIE</div>
            <div class="title">ET DES FINANCES</div>
            <div class="stars" style="margin-left: 40px;">**************</div>
            <div class="subtitle">DIRECTION GÉNÉRALE DU TRÉSOR</div>
            <div class="subtitle">ET DE LA COMPTABILITÉ PUBLIQUE</div>
            <div class="stars" style="margin-left: 40px;">**************</div>
        </div>
        <div class="header-right">
            <div class="title">RÉPUBLIQUE DU MALI</div>
            <div class="subtitle">Un Peuple - Un But - Une Foi</div>
            <div class="stars" style="margin-right: 40px;">**************</div>
        </div>
    </div>

    <div class="main-title">
        RETENUES FNL NON VERSÉES
    </div>
    <div class="etat-titre">{{ $periodeLibelle }}</div>
    @if(!empty($regionLibelle))
        <div class="region">{{ $regionLibelle }}</div>
    @endif
    <div class="note">Mois contrôlés : {{ $moisCouvertsLibelle }}</div>

    <table>
        <thead>
            <tr>
                <th style="width: 22%;">POSTE / RP</th>
                <th style="width: 14%;">TYPE</th>
                <th style="width: 40%;">PAIEMENTS MENSUELS NON ENVOYÉS</th>
                <th style="width: 10%;">NB</th>
                <th style="width: 14%;">SITUATION</th>
            </tr>
        </thead>
        <tbody>
            @forelse($lignes as $ligne)
                @if(($ligne['type'] ?? '') === 'section')
                    <tr class="section-row">
                        <td colspan="5">{{ $ligne['libelle'] }}</td>
                    </tr>
                @else
                    <tr>
                        <td class="text-left">{{ $ligne['libelle'] }}</td>
                        <td>{{ !empty($ligne['est_rp']) ? 'RP' : 'Poste supérieur' }}</td>
                        <td class="text-left">{{ $ligne['mois_manquants_libelle'] }}</td>
                        <td>{{ $ligne['nb_manquants'] }} / {{ $ligne['nb_attendus'] }}</td>
                        <td>{{ $ligne['situation_libelle'] }}</td>
                    </tr>
                @endif
            @empty
                <tr>
                    <td colspan="5">Tous les postes ont versé la retenue FNL pour les mois contrôlés.</td>
                </tr>
            @endforelse
            <tr class="total-row">
                <td class="text-left">TOTAL POSTES EN DÉFAUT</td>
                <td>{{ $nbDefaut }}</td>
                <td class="text-left">Mois manquants : {{ $nbMoisManquants }}</td>
                <td></td>
                <td>À jour : {{ $nbAJour }} / {{ $nbAttendus }}</td>
            </tr>
        </tbody>
    </table>

    <div class="signature-block">
        <div class="date-signature">
            Bamako, le {{ \Carbon\Carbon::now()->format('d/m/Y') }}
        </div>
        <div class="agent-signature">
            L'Agent Comptable Central des Dépôts
        </div>
    </div>
</body>
</html>
