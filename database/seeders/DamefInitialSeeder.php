<?php

namespace Database\Seeders;

use App\Models\AnnexeCatalogueDamef;
use App\Models\AnnexeColonneDamef;
use App\Models\AnnexeTypeDamef;
use App\Models\KpiDamef;
use App\Models\ParametreDamef;
use App\Models\ProgrammeDamef;
use App\Models\RubriqueDamef;
use Illuminate\Database\Seeder;

class DamefInitialSeeder extends Seeder
{
    public function run(): void
    {
        $this->seedProgrammes();
        $this->seedParametres();
        $ids = $this->seedRubriques();
        $this->seedKpis($ids);
        $this->seedAnnexes();
    }

    private function seedProgrammes(): void
    {
        $programmes = [
            ['code' => 'ordinaire', 'libelle' => 'Programme ordinaire', 'couleur' => 'primary', 'ordre' => 1],
            ['code' => 'special', 'libelle' => 'Programme spécial', 'couleur' => 'warning', 'ordre' => 2],
        ];

        foreach ($programmes as $p) {
            ProgrammeDamef::updateOrCreate(['code' => $p['code']], array_merge($p, ['actif' => true]));
        }
    }

    private function seedParametres(): void
    {
        $params = [
            'titre_etat' => "PLAN DE TRESORERIE DE L'ETAT",
            'sous_titre' => 'MEF / DGTCP',
            'unite_libelle' => 'millions de francs CFA',
            'organisme' => 'DAMEF',
        ];

        foreach ($params as $cle => $valeur) {
            ParametreDamef::updateOrCreate(['cle' => $cle], ['valeur' => $valeur]);
        }
    }

    /**
     * Arbre issu du fichier « Tableau de suivi du programme.xlsx ».
     * Format: [code, libelle, parent_code|null, type, formule|null, style, ajout_enfants, ordre]
     */
    private function seedRubriques(): array
    {
        $lignes = [
            // A — Encaissements
            ['A', 'A- TOTAL DES FONDS ENCAISSES', null, 'calcul', 'SUM_CHILDREN', 'total', true, 10],
            ['A1', '1- Encaissements au niveau central (RGF et ACCT)', 'A', 'saisie', null, 'normal', false, 11],
            ['A2', '2- Autres encaissements (Régions, exceptionnels)', 'A', 'saisie', null, 'normal', true, 12],

            // B — Dépenses
            ['B', 'B- Total des dépenses incompréssibles du mois', null, 'calcul', 'SUM_CHILDREN', 'total', false, 20],
            ['B_BUD', 'Dépenses budgétaires', 'B', 'calcul', 'SUM_CHILDREN', 'total', false, 21],

            // 1 Obligatoires
            ['B1', '1 - Dépenses Obligatoires', 'B_BUD', 'calcul', 'SUM_CHILDREN', 'total', true, 30],
            ['B1_SAL', 'Salaires du mois', 'B1', 'saisie', null, 'normal', false, 31],
            ['B1_ANSE', 'ANSE (Opérations spéciales)', 'B1', 'saisie', null, 'normal', false, 32],
            ['B1_PGAO', 'PGAO (Défense)', 'B1', 'saisie', null, 'normal', false, 33],
            ['B1_PGAS', 'PGAS (Défense)', 'B1', 'saisie', null, 'normal', false, 34],
            ['B1_PRES', 'Fonctionnement Présidence', 'B1', 'saisie', null, 'normal', true, 35],

            ['M1', 'Marges après Dépenses Obligatoires', null, 'calcul', 'A - B1', 'marge', false, 40],

            // 2 Prioritaires
            ['B2', '2 - Dépenses Prioritaires', 'B_BUD', 'calcul', 'SUM_CHILDREN', 'total', true, 50],
            ['B2_BOURSES', 'Bourses scolaires', 'B2', 'saisie', null, 'normal', false, 51],
            ['B2_PRIM', 'Fonctionnement Primature', 'B2', 'saisie', null, 'normal', false, 52],
            ['B2_CNT', 'Fonctionnement CNT', 'B2', 'saisie', null, 'normal', false, 53],
            ['B2_ANSE_F', 'Fonctionnement ANSE', 'B2', 'saisie', null, 'normal', false, 54],
            ['B2_REG_DEF', 'Régies Ministère de la Défense', 'B2', 'saisie', null, 'normal', false, 55],
            ['B2_CARB_DEF', 'Carburant Ministère de la Défense', 'B2', 'saisie', null, 'normal', false, 56],
            ['B2_REG_SEC', 'Régies Ministère de la Sécurité', 'B2', 'saisie', null, 'normal', false, 57],
            ['B2_INST', 'Fonctionnement autres Institutions', 'B2', 'calcul', 'SUM_CHILDREN', 'normal', true, 58],
            ['B2_INST_CC', 'dont Cour constitutionnelle', 'B2_INST', 'saisie', null, 'normal', false, 59],
            ['B2_INST_CS', 'Cour suprême', 'B2_INST', 'saisie', null, 'normal', false, 60],
            ['B2_INST_CESEC', 'CESEC', 'B2_INST', 'saisie', null, 'normal', false, 61],
            ['B2_INST_AUT', 'AUTRES', 'B2_INST', 'saisie', null, 'normal', true, 62],
            ['B2_AUT_IND', 'Fonctionnement Autorités indépendantes', 'B2', 'calcul', 'SUM_CHILDREN', 'normal', true, 63],
            ['B2_BVG', 'dont BVG', 'B2_AUT_IND', 'saisie', null, 'normal', false, 64],
            ['B2_AIGE', 'AIGE', 'B2_AUT_IND', 'saisie', null, 'normal', false, 65],
            ['B2_OCLEI', 'OCLEI', 'B2_AUT_IND', 'saisie', null, 'normal', false, 66],
            ['B2_APDP', 'APDP', 'B2_AUT_IND', 'saisie', null, 'normal', false, 67],
            ['B2_ARMDS', 'ARMDS', 'B2_AUT_IND', 'saisie', null, 'normal', false, 68],
            ['B2_CONTRIB', 'Contributions Organisations', 'B2', 'saisie', null, 'normal', false, 69],
            ['B2_REG_SPORT', 'Régie Ministère des Sports', 'B2', 'saisie', null, 'normal', false, 70],
            ['B2_REG_AUT', 'Régies des autres Départements', 'B2', 'saisie', null, 'normal', true, 71],
            ['B2_GAP_DETTE', 'Couverture du gap de remboursement / dette de marché', 'B2', 'saisie', null, 'normal', false, 72],
            ['B2_DETTE_EXT', 'Service de la Dette Extérieure', 'B2', 'saisie', null, 'normal', false, 73],
            ['B2_AMB', 'Ambassades', 'B2', 'saisie', null, 'normal', false, 74],
            ['B2_EPN', 'Subventions Fonctionnement EPN et projets', 'B2', 'calcul', 'SUM_CHILDREN', 'normal', true, 75],
            ['B2_CSA', 'dont CSA', 'B2_EPN', 'saisie', null, 'normal', false, 76],
            ['B2_CMSS', 'CMSS', 'B2_EPN', 'saisie', null, 'normal', false, 77],
            ['B2_ON', 'Office du Niger', 'B2_EPN', 'saisie', null, 'normal', false, 78],
            ['B2_APEJ', 'APEJ', 'B2_EPN', 'saisie', null, 'normal', false, 79],
            ['B2_FAFPA', 'FAFPA', 'B2_EPN', 'saisie', null, 'normal', false, 80],
            ['B2_SNJ', 'SNJ', 'B2_EPN', 'saisie', null, 'normal', false, 81],
            ['B2_ANAM', 'ANAM', 'B2_EPN', 'saisie', null, 'normal', false, 82],
            ['B2_ANICT', 'ANICT', 'B2_EPN', 'saisie', null, 'normal', false, 83],
            ['B2_APTM', 'APTM', 'B2_EPN', 'saisie', null, 'normal', false, 84],
            ['B2_OMH', 'OMH', 'B2_EPN', 'saisie', null, 'normal', false, 85],
            ['B2_EPIC', 'EPIC et Sociétés publiques', 'B2', 'calcul', 'SUM_CHILDREN', 'normal', true, 86],
            ['B2_EDM', 'EDM', 'B2_EPIC', 'saisie', null, 'normal', false, 87],
            ['B2_SOMAGEP', 'SOMAGEP', 'B2_EPIC', 'saisie', null, 'normal', false, 88],
            ['B2_PPM', 'PPM', 'B2_EPIC', 'saisie', null, 'normal', false, 89],
            ['B2_SMTD', 'SMTD', 'B2_EPIC', 'saisie', null, 'normal', false, 90],
            ['B2_ORTM', 'ORTM', 'B2_EPIC', 'saisie', null, 'normal', false, 91],
            ['B2_PRIMES', 'Primes, Heures supplémentaires', 'B2', 'saisie', null, 'normal', false, 92],
            ['B2_AUTRES_ADM', 'Autres dépenses Administrations (carburants, missions...)', 'B2', 'saisie', null, 'normal', true, 93],

            ['M2', 'Marges après Dépenses prioritaires', null, 'calcul', 'M1 - B2', 'marge', false, 100],

            // 3 À arbitrer
            ['B3', '3 - Dépenses budgétaires à arbitrer', 'B_BUD', 'calcul', 'SUM_CHILDREN', 'total', true, 110],
            ['B3_ENVOIS', 'Envois de fonds pour dépenses régionales et ACCT', 'B3', 'saisie', null, 'normal', true, 111],

            ['C', 'Solde après dépenses incompréssibles C=A-B', null, 'calcul', 'A - B', 'marge', false, 120],

            // Autres sources
            ['SRC', 'AUTRES SOURCES DE FINANCEMENT', null, 'groupe', null, 'titre', false, 130],
            ['D', 'D- Prélèvement sur réserves', null, 'calcul', 'SUM_CHILDREN', 'total', true, 140],
            ['D_SAL_REG', 'Réserves salaires régions', 'D', 'saisie', null, 'normal', false, 141],
            ['D_SPEC', 'Réserves spécifiques', 'D', 'saisie', null, 'normal', true, 142],

            ['F', 'F- Financement net sur le marché', null, 'calcul', 'SUM_CHILDREN', 'total', true, 150],
            ['F_EMIS', 'Émissions de Bons et Obligations du Trésor', 'F', 'saisie', null, 'normal', false, 151],
            ['F_APE', 'Ressources APE', 'F', 'saisie', null, 'normal', true, 152],
            ['F_REMB', 'Remboursements de la dette de marché (-)', 'F', 'saisie', null, 'normal', false, 153],

            ['SOLDE_ARB', 'SOLDE DISPONIBLE A ARBITRER (C+D+F)', null, 'calcul', 'C + D + F', 'total', false, 160],

            ['ARBIT', 'Arbitrage du solde disponible', null, 'groupe', null, 'titre', false, 170],
            ['ARB_CONST', 'Constitution des réserves', null, 'calcul', 'SUM_CHILDREN', 'normal', true, 171],
            ['ARB_REGUL', 'Régularisation des prélèvements', 'ARB_CONST', 'saisie', null, 'normal', false, 172],
            ['ARB_CONST_RES', 'Constitutions de réserves', 'ARB_CONST', 'saisie', null, 'normal', true, 173],
            ['ARB_AUTRES', 'Autres dépenses à exécuter', null, 'calcul', 'SUM_CHILDREN', 'normal', true, 180],
            ['ARB_ENVOIS', 'Envois de fonds aux postes', 'ARB_AUTRES', 'saisie', null, 'normal', true, 181],
            ['ARB_DIV', 'Autres (divers)', 'ARB_AUTRES', 'saisie', null, 'normal', true, 182],
            ['ARB_APUR', 'Apurement des instances de paiement', null, 'saisie', null, 'normal', true, 190],

            ['ECART', 'ECART', null, 'calcul', 'SOLDE_ARB - ARB_CONST - ARB_AUTRES - ARB_APUR', 'marge', false, 200],
        ];

        $ids = [];
        foreach ($lignes as [$code, $libelle, $parentCode, $type, $formule, $style, $ajout, $ordre]) {
            $parentId = $parentCode ? ($ids[$parentCode] ?? null) : null;
            $saisie = $type === 'saisie';
            $rubrique = RubriqueDamef::updateOrCreate(
                ['code' => $code],
                [
                    'libelle' => $libelle,
                    'parent_id' => $parentId,
                    'ordre' => $ordre,
                    'actif' => true,
                    'type_ligne' => $type,
                    'formule' => $formule,
                    'style' => $style,
                    'saisie_autorisee' => $saisie,
                    'afficher_dans_etat' => true,
                    'afficher_dans_dashboard' => in_array($code, ['A', 'B', 'C', 'SOLDE_ARB', 'ECART'], true),
                    'ajout_enfants_autorise' => (bool) $ajout,
                ]
            );
            $ids[$code] = $rubrique->id;
        }

        return $ids;
    }

    private function seedKpis(array $ids): void
    {
        $kpis = [
            ['code' => 'A', 'libelle' => 'Total encaissé', 'icone' => 'tabler-coins', 'couleur' => 'success', 'ordre' => 1],
            ['code' => 'B', 'libelle' => 'Dépenses incompréssibles', 'icone' => 'tabler-cash-off', 'couleur' => 'danger', 'ordre' => 2],
            ['code' => 'C', 'libelle' => 'Solde C = A − B', 'icone' => 'tabler-scale', 'couleur' => 'info', 'ordre' => 3],
            ['code' => 'SOLDE_ARB', 'libelle' => 'Solde à arbitrer', 'icone' => 'tabler-report-money', 'couleur' => 'primary', 'ordre' => 4],
            ['code' => 'ECART', 'libelle' => 'Écart', 'icone' => 'tabler-alert-triangle', 'couleur' => 'warning', 'ordre' => 5],
        ];

        foreach ($kpis as $kpi) {
            if (!isset($ids[$kpi['code']])) {
                continue;
            }
            KpiDamef::updateOrCreate(
                ['rubrique_id' => $ids[$kpi['code']]],
                [
                    'libelle' => $kpi['libelle'],
                    'icone' => $kpi['icone'],
                    'couleur' => $kpi['couleur'],
                    'ordre' => $kpi['ordre'],
                    'actif' => true,
                ]
            );
        }
    }

    private function seedAnnexes(): void
    {
        // Instances
        $instances = AnnexeTypeDamef::updateOrCreate(
            ['code' => 'instances'],
            ['libelle' => 'Apurement des instances', 'mode' => 'lignes_libres', 'ordre' => 1, 'actif' => true]
        );
        AnnexeColonneDamef::updateOrCreate(
            ['annexe_type_id' => $instances->id, 'code' => 'montant'],
            ['libelle' => 'Montant', 'type_donnee' => 'decimal', 'formule' => null, 'ordre' => 1]
        );

        // Recouvrement
        $recouv = AnnexeTypeDamef::updateOrCreate(
            ['code' => 'recouvrement'],
            ['libelle' => 'Suivi du recouvrement', 'mode' => 'lignes_catalogue', 'ordre' => 2, 'actif' => true]
        );
        foreach ([
            ['previsions', 'Prévisions', 'decimal', null, 1],
            ['realisations', 'Réalisations', 'decimal', null, 2],
            ['ecart', 'Écart', 'calcul', 'previsions - realisations', 3],
        ] as [$code, $lib, $type, $formule, $ordre]) {
            AnnexeColonneDamef::updateOrCreate(
                ['annexe_type_id' => $recouv->id, 'code' => $code],
                ['libelle' => $lib, 'type_donnee' => $type, 'formule' => $formule, 'ordre' => $ordre]
            );
        }
        foreach ([['DGI', 'DGI', 1], ['DGD', 'DGD', 2], ['DGDC', 'DGDC', 3]] as [$code, $lib, $ordre]) {
            AnnexeCatalogueDamef::updateOrCreate(
                ['annexe_type_id' => $recouv->id, 'code' => $code],
                ['libelle' => $lib, 'ordre' => $ordre, 'actif' => true]
            );
        }

        // Réserves
        $reserves = AnnexeTypeDamef::updateOrCreate(
            ['code' => 'reserves'],
            ['libelle' => 'Situation des réserves', 'mode' => 'lignes_catalogue', 'ordre' => 3, 'actif' => true]
        );
        AnnexeColonneDamef::updateOrCreate(
            ['annexe_type_id' => $reserves->id, 'code' => 'montant'],
            ['libelle' => 'Montant', 'type_donnee' => 'decimal', 'formule' => null, 'ordre' => 1]
        );
        AnnexeColonneDamef::updateOrCreate(
            ['annexe_type_id' => $reserves->id, 'code' => 'observation'],
            ['libelle' => 'Observations', 'type_donnee' => 'texte', 'formule' => null, 'ordre' => 2]
        );
        $typesReserves = [
            ['SAL', 'Réserves Salaires', 1],
            ['DETTE_MKT', 'Réserves Dettes de marché', 2],
            ['DETTE_EXT', 'Réserves Dette extérieure', 3],
            ['ANSE', 'Réserves ANSE', 4],
            ['ELEC', 'Réserves Elections', 5],
            ['ECOLES', 'Réserves Ecoles privées', 6],
            ['STRAT', 'Réserves stratégiques', 7],
            ['MEF', 'Réserves MEF', 8],
            ['BNDA', 'Réserves BNDA', 9],
            ['AUTRES', 'Autres Réserves', 10],
        ];
        foreach ($typesReserves as [$code, $lib, $ordre]) {
            AnnexeCatalogueDamef::updateOrCreate(
                ['annexe_type_id' => $reserves->id, 'code' => $code],
                ['libelle' => $lib, 'ordre' => $ordre, 'actif' => true]
            );
        }
    }
}
