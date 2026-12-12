<?php

namespace App\Services;

use App\Models\AnnexeColonneDamef;
use App\Models\AnnexeLigneDamef;
use Illuminate\Support\Collection;

class DamefAnnexeCalculService
{
    /**
     * Calcule les valeurs d'une ligne d'annexe (y compris colonnes calculées).
     *
     * @return array<string, float|string|null> code colonne => valeur
     */
    public function valeursLigne(AnnexeLigneDamef $ligne, Collection $colonnes): array
    {
        $vals = $ligne->valeurs->keyBy('colonne_id');
        $parCode = [];

        foreach ($colonnes as $colonne) {
            if ($colonne->type_donnee === 'calcul') {
                continue;
            }
            $v = $vals->get($colonne->id);
            if ($colonne->type_donnee === 'texte') {
                $parCode[$colonne->code] = $v?->valeur_texte;
            } else {
                $parCode[$colonne->code] = (float) ($v?->valeur_nombre ?? 0);
            }
        }

        foreach ($colonnes as $colonne) {
            if ($colonne->type_donnee !== 'calcul') {
                continue;
            }
            $parCode[$colonne->code] = $this->evaluer($colonne->formule ?? '', $parCode);
        }

        return $parCode;
    }

    /**
     * @param  array<string, float|string|null>  $variables
     */
    public function evaluer(string $formule, array $variables): float
    {
        $expr = strtolower(preg_replace('/\s+/', '', trim($formule)) ?? '');
        if ($expr === '') {
            return 0.0;
        }

        $tokens = preg_split('/([+\-*\/()])/', $expr, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY);
        if ($tokens === false) {
            return 0.0;
        }

        $php = '';
        foreach ($tokens as $token) {
            if (in_array($token, ['+', '-', '*', '/', '(', ')'], true)) {
                $php .= $token;
                continue;
            }
            if (is_numeric($token)) {
                $php .= $token;
                continue;
            }
            if (preg_match('/^[a-z][a-z0-9_]*$/', $token)) {
                $php .= '(' . (float) ($variables[$token] ?? 0) . ')';
                continue;
            }
            return 0.0;
        }

        if ($php === '' || !preg_match('/^[\d\.\+\-\*\/\(\)]+$/', $php)) {
            return 0.0;
        }

        try {
            return (float) eval("return {$php};");
        } catch (\Throwable) {
            return 0.0;
        }
    }

    /**
     * Structure exportable pour une annexe sur plusieurs situations.
     *
     * @param  Collection<int, \App\Models\SituationDamef>  $situations
     */
    public function construireExportAnnexe($type, Collection $situations): array
    {
        $colonnes = $type->colonnes;
        $libellesUniques = [];

        foreach ($situations as $situation) {
            foreach ($situation->annexesLignes->where('annexe_type_id', $type->id) as $ligne) {
                $lib = $ligne->libelleAffiche();
                if ($lib !== '') {
                    $libellesUniques[$lib] = true;
                }
            }
        }

        $rows = [];
        foreach (array_keys($libellesUniques) as $libelle) {
            $row = [
                'libelle' => $libelle,
                'valeurs' => [], // situation_id => [code_col => valeur]
                'totaux' => [],
            ];
            foreach ($colonnes as $col) {
                $row['totaux'][$col->code] = $col->type_donnee === 'texte' ? null : 0.0;
            }

            foreach ($situations as $situation) {
                $ligne = $situation->annexesLignes
                    ->where('annexe_type_id', $type->id)
                    ->first(fn ($l) => $l->libelleAffiche() === $libelle);

                if (!$ligne) {
                    $row['valeurs'][$situation->id] = [];
                    continue;
                }

                $calc = $this->valeursLigne($ligne, $colonnes);
                $row['valeurs'][$situation->id] = $calc;
                foreach ($colonnes as $col) {
                    if ($col->type_donnee === 'texte') {
                        continue;
                    }
                    $row['totaux'][$col->code] = ($row['totaux'][$col->code] ?? 0) + (float) ($calc[$col->code] ?? 0);
                }
            }
            $rows[] = $row;
        }

        return [
            'type' => $type,
            'colonnes' => $colonnes,
            'lignes' => $rows,
        ];
    }
}
