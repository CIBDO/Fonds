<?php

if (! function_exists('format_montant_damef')) {
    /**
     * Affiche un montant : séparateur de milliers (espace),
     * décimales uniquement si nécessaires (max 3).
     */
    function format_montant_damef(float|int|string|null $montant): string
    {
        if ($montant === null || $montant === '') {
            return '0';
        }

        $n = (float) $montant;
        if (abs($n - round($n)) < 0.0000001) {
            return number_format(round($n), 0, ',', ' ');
        }

        $formatted = number_format($n, 3, ',', ' ');

        return rtrim(rtrim($formatted, '0'), ',');
    }
}

if (! function_exists('parse_montant_damef')) {
    /**
     * Parse une saisie FR (espaces milliers, virgule décimale) vers float.
     */
    function parse_montant_damef(mixed $valeur): float
    {
        if ($valeur === null || $valeur === '') {
            return 0.0;
        }
        if (is_int($valeur) || is_float($valeur)) {
            return (float) $valeur;
        }

        $s = trim((string) $valeur);
        $s = str_replace(["\xc2\xa0", ' ', '_'], '', $s);

        if (str_contains($s, ',') && str_contains($s, '.')) {
            if (strrpos($s, ',') > strrpos($s, '.')) {
                $s = str_replace('.', '', $s);
                $s = str_replace(',', '.', $s);
            } else {
                $s = str_replace(',', '', $s);
            }
        } elseif (str_contains($s, ',')) {
            $s = str_replace(',', '.', $s);
        }

        return is_numeric($s) ? (float) $s : 0.0;
    }
}
