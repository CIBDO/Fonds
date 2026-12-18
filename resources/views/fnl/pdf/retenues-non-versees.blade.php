<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>{{ $titreEtat }} {{ $periodeLibelle }}</title>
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

        .etat-badge {
            display: inline-block;
            padding: 1px 5px;
            margin: 1px;
            border-radius: 3px;
            font-size: 11px;
        }

        .etat-verse { background-color: #d1f2d1; border: 1px solid #8ccf8c; color: #1b5e20; }
        .etat-manquant { background-color: #ffe8cc; border: 1px solid #f0b06a; color: #8a4b00; }
        .etat-rejete { background-color: #f8d7da; border: 1px solid #e08a92; color: #842029; }

        .text-left { text-align: left; }

        .section-row td {
            background-color: #cfe8f3;
            font-weight: bold;
            text-align: center;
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
        {{ $titreEtat }}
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
                <th style="width: 40%;">ÉTAT DES PAIEMENTS MENSUELS</th>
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
                        <td class="text-left">
                            @foreach($ligne['etat_mois'] as $moisEtat)
                                <span class="etat-badge {{ match($moisEtat['etat']) { 'verse' => 'etat-verse', 'rejete' => 'etat-rejete', default => 'etat-manquant' } }}">
                                    {{ $moisEtat['libelle'] }}@if($moisEtat['etat'] === 'rejete') (rejeté)@endif
                                </span>
                            @endforeach
                        </td>
                        <td>{{ $ligne['nb_verses'] }} / {{ $ligne['nb_attendus'] }}</td>
                        <td>{{ $ligne['situation_libelle'] }}</td>
                    </tr>
                @endif
            @empty
                <tr>
                    <td colspan="5">
                        @if($situationFiltre === 'a_jour')
                            Aucun poste à jour pour les mois contrôlés.
                        @else
                            Tous les postes ont versé la retenue FNL pour les mois contrôlés.
                        @endif
                    </td>
                </tr>
            @endforelse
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
