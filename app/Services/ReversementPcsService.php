<?php

namespace App\Services;

use App\Models\DeclarationPcs;
use App\Models\DestockagePcsPoste;
use App\Models\Poste;

/**
 * Cohérence entre les reversements (déclarations PCS) et les règlements/déstockages de l'ACCD.
 *
 * Règles :
 *  - un règlement ne peut pas dépasser le reversement déclaré de l'entité ;
 *  - exception : pour un poste "reversement_par_acct" (ex. RGF), c'est l'ACCD qui reverse
 *    à la place du poste : le règlement vaut reversement et la déclaration est alignée automatiquement ;
 *  - une déclaration ne peut plus passer sous le montant déjà réglé.
 */
class ReversementPcsService
{
    /**
     * Total des règlements validés pour une entité et une période.
     */
    public static function montantDestocke(?int $posteId, ?int $bureauId, string $programme, int $mois, int $annee): float
    {
        if (!$posteId && !$bureauId) {
            return 0.0;
        }

        $query = DestockagePcsPoste::query()
            ->whereHas('destockage', function ($q) use ($programme, $mois, $annee) {
                $q->where('programme', $programme)
                    ->where('periode_mois', $mois)
                    ->where('periode_annee', $annee)
                    ->where('statut', 'valide');
            });

        if ($posteId) {
            $query->where('poste_id', $posteId);
        } else {
            $query->where('bureau_douane_id', $bureauId);
        }

        return (float) $query->sum('montant_destocke');
    }

    /**
     * Le poste est-il de ceux dont l'ACCD effectue le reversement ?
     */
    public static function estReverseParAcct(?int $posteId): bool
    {
        if (!$posteId) {
            return false;
        }

        return (bool) Poste::whereKey($posteId)->value('reversement_par_acct');
    }

    /**
     * Aligne le reversement d'un poste "reversement par l'ACCD" sur le total réglé.
     * Retourne true si la déclaration a été modifiée.
     */
    public static function aligner(int $posteId, string $programme, int $mois, int $annee): bool
    {
        if (!self::estReverseParAcct($posteId)) {
            return false;
        }

        $destocke = self::montantDestocke($posteId, null, $programme, $mois, $annee);
        if ($destocke <= 0) {
            return false;
        }

        $declaration = DeclarationPcs::where('poste_id', $posteId)
            ->whereNull('bureau_douane_id')
            ->where('programme', $programme)
            ->where('mois', $mois)
            ->where('annee', $annee)
            ->where('statut', 'valide')
            ->first();

        if (!$declaration || (float) $declaration->montant_reversement >= $destocke) {
            return false;
        }

        $note = 'Reversement effectué par l\'ACCD (règlement) : '
            .number_format($destocke, 0, ',', ' ').' FCFA';
        $observation = trim((string) $declaration->observation);

        $declaration->montant_reversement = $destocke;
        $declaration->observation = $observation === '' ? $note : $observation.' | '.$note;
        $declaration->save();

        return true;
    }
}
