<?php

namespace App\Services;

use App\Models\RubriqueDamef;
use App\Models\SituationDamef;
use Illuminate\Support\Collection;

class DamefCalculService
{
    /**
     * @param  array<int, float|string|null>  $montantsSaisis  rubrique_id => montant
     * @return array{montants: array<string, float>, par_id: array<int, float>, erreurs: array<string>}
     */
    public function calculer(Collection $rubriques, array $montantsSaisis): array
    {
        $byCode = $rubriques->keyBy('code');
        $byId = $rubriques->keyBy('id');
        $enfants = $rubriques->groupBy('parent_id');

        $valeurs = [];
        $erreurs = [];
        $enCours = [];

        $resolve = function (RubriqueDamef $rub) use (&$resolve, &$valeurs, &$erreurs, &$enCours, $byCode, $enfants, $montantsSaisis, $byId): float {
            if (array_key_exists($rub->code, $valeurs)) {
                return $valeurs[$rub->code];
            }
            if (isset($enCours[$rub->code])) {
                $erreurs[] = "Cycle détecté sur la rubrique {$rub->code}";
                return 0.0;
            }
            $enCours[$rub->code] = true;

            $montant = 0.0;

            if ($rub->type_ligne === 'saisie') {
                $montant = (float) ($montantsSaisis[$rub->id] ?? 0);
            } elseif ($rub->type_ligne === 'groupe') {
                $montant = 0.0;
            } else {
                $formule = trim((string) ($rub->formule ?? ''));
                if ($formule === '' || strtoupper($formule) === 'SUM_CHILDREN') {
                    $montant = 0.0;
                    foreach ($enfants->get($rub->id, collect()) as $enfant) {
                        if (!$enfant->actif) {
                            continue;
                        }
                        $montant += $resolve($enfant);
                    }
                } else {
                    $montant = $this->evaluerExpression($formule, function (string $code) use ($resolve, $byCode, &$erreurs): float {
                        if (!$byCode->has($code)) {
                            $erreurs[] = "Code inconnu dans formule : {$code}";
                            return 0.0;
                        }
                        return $resolve($byCode->get($code));
                    }, $erreurs);
                }
            }

            $valeurs[$rub->code] = $montant;
            unset($enCours[$rub->code]);

            return $montant;
        };

        foreach ($rubriques->where('actif', true)->sortBy('ordre') as $rubrique) {
            $resolve($rubrique);
        }

        $parId = [];
        foreach ($byId as $id => $rub) {
            $parId[$id] = $valeurs[$rub->code] ?? 0.0;
        }

        return [
            'montants' => $valeurs,
            'par_id' => $parId,
            'erreurs' => array_values(array_unique($erreurs)),
        ];
    }

    /**
     * Calcule les montants pour une situation (valeurs saisies en base).
     */
    public function calculerSituation(SituationDamef $situation, ?Collection $rubriques = null): array
    {
        $rubriques = $rubriques ?? RubriqueDamef::query()->orderBy('ordre')->get();
        $saisies = $situation->valeurs()
            ->get()
            ->pluck('montant', 'rubrique_id')
            ->map(fn ($m) => (float) $m)
            ->all();

        return $this->calculer($rubriques, $saisies);
    }

    /**
     * @param  callable(string): float  $lookup
     */
    private function evaluerExpression(string $formule, callable $lookup, array &$erreurs): float
    {
        $expr = strtoupper(trim($formule));
        $expr = preg_replace('/\s+/', '', $expr) ?? '';

        // Remplacer les codes (lettres/chiffres/_) par leurs valeurs numériques
        $tokens = preg_split('/([+\-*\/()])/', $expr, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY);
        if ($tokens === false) {
            $erreurs[] = "Formule invalide : {$formule}";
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
            if (preg_match('/^[A-Z][A-Z0-9_]*$/', $token)) {
                $valeur = (float) $lookup($token);
                // Préserver le signe pour les valeurs négatives
                $php .= '(' . $valeur . ')';
                continue;
            }
            $erreurs[] = "Jeton invalide dans formule ({$formule}) : {$token}";
            return 0.0;
        }

        if ($php === '' || !preg_match('/^[\d\.\+\-\*\/\(\)]+$/', $php)) {
            $erreurs[] = "Expression non sécurisée : {$formule}";
            return 0.0;
        }

        try {
            /** @var float|int $result */
            $result = eval("return {$php};");
            return (float) $result;
        } catch (\Throwable $e) {
            $erreurs[] = "Erreur d'évaluation ({$formule}) : " . $e->getMessage();
            return 0.0;
        }
    }

    /**
     * Profondeur d'indentation pour l'affichage.
     *
     * @return array<int, int> rubrique_id => niveau
     */
    public function niveaux(Collection $rubriques): array
    {
        $byId = $rubriques->keyBy('id');
        $niveaux = [];

        foreach ($rubriques as $rub) {
            $niveau = 0;
            $courant = $rub;
            $guard = 0;
            while ($courant->parent_id && $byId->has($courant->parent_id) && $guard < 20) {
                $niveau++;
                $courant = $byId->get($courant->parent_id);
                $guard++;
            }
            $niveaux[$rub->id] = $niveau;
        }

        return $niveaux;
    }
}
