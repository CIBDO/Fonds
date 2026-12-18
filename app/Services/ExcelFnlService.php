<?php

namespace App\Services;

use PhpOffice\PhpSpreadsheet\RichText\RichText;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Color;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExcelFnlService
{
    private const TAILLE_POLICE = 12;

    /**
     * Génère l'état FNL au format Excel, à partir des données de PaiementFnlController::construireEtat().
     *
     * @param  array<string, mixed>  $donnees
     */
    public static function etatResponse(array $donnees, string $filename): StreamedResponse
    {
        $spreadsheet = new Spreadsheet();
        $spreadsheet->getDefaultStyle()->getFont()->setSize(self::TAILLE_POLICE);

        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Etat FNL');

        $avecStatut = (bool) ($donnees['afficherStatut'] ?? false);
        $derniereCol = $avecStatut ? 'E' : 'D';

        // Titre
        $r = 1;
        $sheet->setCellValue("A{$r}", 'TABLEAU DE PAIEMENT FONDS NATIONAL DE LOGEMENT (FNL) '.$donnees['periodeLibelle'].' — '.$donnees['etatTitre']);
        self::ligneCentree($sheet, $r, $derniereCol, 14, true);
        $r++;

        // Intitulé officiel
        $sheet->setCellValue("A{$r}", (string) $donnees['intituleOfficiel']);
        self::ligneCentree($sheet, $r, $derniereCol, self::TAILLE_POLICE, false);
        $r++;

        if (!empty($donnees['regionLibelle'])) {
            $sheet->setCellValue("A{$r}", (string) $donnees['regionLibelle']);
            self::ligneCentree($sheet, $r, $derniereCol, self::TAILLE_POLICE, false);
            $r++;
        }

        $r++; // ligne vide

        // En-tête du tableau
        $entete = ['LIBELLÉS', 'MONTANT FCFA', 'RÉF DE PAIEMENT', 'OBSERVATION'];
        if ($avecStatut) {
            $entete[] = 'STATUT';
        }
        $sheet->fromArray([$entete], null, "A{$r}");
        $sheet->getStyle("A{$r}:{$derniereCol}{$r}")->getFont()->setBold(true);
        $sheet->getStyle("A{$r}:{$derniereCol}{$r}")->getFill()
            ->setFillType(Fill::FILL_SOLID)
            ->getStartColor()->setARGB('FFF0F0F0');
        $debutTableau = $r;
        $r++;

        // Lignes
        $lignes = $donnees['lignes'] ?? [];
        if ($lignes === []) {
            $sheet->setCellValue("A{$r}", 'Aucun paiement pour cette période.');
            $sheet->mergeCells("A{$r}:{$derniereCol}{$r}");
            $r++;
        }

        foreach ($lignes as $ligne) {
            if (($ligne['type'] ?? '') === 'section') {
                $sheet->setCellValue("A{$r}", (string) $ligne['libelle']);
                $sheet->mergeCells("A{$r}:{$derniereCol}{$r}");
                $sheet->getStyle("A{$r}:{$derniereCol}{$r}")->getFont()->setBold(true);
                $sheet->getStyle("A{$r}:{$derniereCol}{$r}")->getFill()
                    ->setFillType(Fill::FILL_SOLID)
                    ->getStartColor()->setARGB('FFCFE8F3');
                $sheet->getStyle("A{$r}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            } elseif (($ligne['type'] ?? '') === 'soustotal') {
                $valeurs = [(string) $ligne['libelle'], (float) ($ligne['montant'] ?? 0), '', ''];
                if ($avecStatut) {
                    $valeurs[] = '';
                }
                $sheet->fromArray([$valeurs], null, "A{$r}");
                $sheet->getStyle("A{$r}:{$derniereCol}{$r}")->getFont()->setBold(true);
                $sheet->getStyle("A{$r}:{$derniereCol}{$r}")->getFill()
                    ->setFillType(Fill::FILL_SOLID)
                    ->getStartColor()->setARGB(!empty($ligne['general']) ? 'FFD9E2EC' : 'FFEEF3F7');
                $sheet->getStyle("B{$r}")->getNumberFormat()->setFormatCode('#,##0');
            } else {
                $valeurs = [
                    (string) $ligne['libelle'],
                    (float) ($ligne['montant'] ?? 0),
                    (string) ($ligne['reference'] ?? ''),
                    (string) ($ligne['observation'] ?? ''),
                ];
                if ($avecStatut) {
                    $valeurs[] = (string) ($ligne['statut_libelle'] ?? '');
                }
                $sheet->fromArray([$valeurs], null, "A{$r}");
                $sheet->getStyle("B{$r}")->getNumberFormat()->setFormatCode('#,##0');
            }
            $r++;
        }

        // Total général
        $valeursTotal = ['TOTAL', (float) $donnees['totalRetenue'], '', ''];
        if ($avecStatut) {
            $valeursTotal[] = '';
        }
        $sheet->fromArray([$valeursTotal], null, "A{$r}");
        $sheet->getStyle("A{$r}:{$derniereCol}{$r}")->getFont()->setBold(true);
        $sheet->getStyle("B{$r}")->getNumberFormat()->setFormatCode('#,##0');
        $r++;

        // Détail par statut pour l'état Soumis et validé
        if ($avecStatut) {
            $sheet->fromArray([['dont validés', (float) $donnees['totalValide'], '', '', '']], null, "A{$r}");
            $sheet->getStyle("B{$r}")->getNumberFormat()->setFormatCode('#,##0');
            $r++;
            $sheet->fromArray([['dont soumis', (float) $donnees['totalSoumis'], '', '', '']], null, "A{$r}");
            $sheet->getStyle("B{$r}")->getNumberFormat()->setFormatCode('#,##0');
            $r++;
        }

        $finTableau = $r - 1;

        // Bordures et retours à la ligne
        $sheet->getStyle("A{$debutTableau}:{$derniereCol}{$finTableau}")
            ->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
        $sheet->getStyle("A{$debutTableau}:{$derniereCol}{$finTableau}")
            ->getAlignment()->setWrapText(true)->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getStyle("B{$debutTableau}:B{$finTableau}")
            ->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        // Largeurs de colonnes
        $sheet->getColumnDimension('A')->setWidth(55);
        $sheet->getColumnDimension('B')->setWidth(20);
        $sheet->getColumnDimension('C')->setWidth(40);
        $sheet->getColumnDimension('D')->setWidth(35);
        if ($avecStatut) {
            $sheet->getColumnDimension('E')->setWidth(16);
        }

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /**
     * État des postes n'ayant pas versé la retenue FNL sur une plage de dates.
     *
     * @param  array<string, mixed>  $donnees
     */
    public static function retenuesNonVerseesResponse(array $donnees, string $filename): StreamedResponse
    {
        $spreadsheet = new Spreadsheet();
        $spreadsheet->getDefaultStyle()->getFont()->setSize(self::TAILLE_POLICE);

        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle(match ($donnees['situationFiltre'] ?? 'defaut') {
            'a_jour' => 'À jour',
            'tous' => 'Situation',
            default => 'Non versées',
        });
        $derniereCol = 'F';

        $r = 1;
        $sheet->setCellValue("A{$r}", ($donnees['titreEtat'] ?? 'RETENUES FNL NON VERSÉES').' '.$donnees['periodeLibelle']);
        self::ligneCentree($sheet, $r, $derniereCol, 14, true);
        $r++;

        $sheet->setCellValue("A{$r}", (string) $donnees['intituleOfficiel']);
        self::ligneCentree($sheet, $r, $derniereCol, self::TAILLE_POLICE, false);
        $r++;

        if (!empty($donnees['regionLibelle'])) {
            $sheet->setCellValue("A{$r}", (string) $donnees['regionLibelle']);
            self::ligneCentree($sheet, $r, $derniereCol, self::TAILLE_POLICE, false);
            $r++;
        }

        $sheet->setCellValue("A{$r}", 'Mois contrôlés : '.$donnees['moisCouvertsLibelle']);
        self::ligneCentree($sheet, $r, $derniereCol, self::TAILLE_POLICE, false);
        $r += 2;

        $entete = ['POSTE SUPÉRIEUR', 'POSTE / RP', 'TYPE', 'ÉTAT DES PAIEMENTS MENSUELS', 'NB À JOUR / CONTRÔLÉS', 'SITUATION'];
        $sheet->fromArray([$entete], null, "A{$r}");
        $sheet->getStyle("A{$r}:{$derniereCol}{$r}")->getFont()->setBold(true);
        $sheet->getStyle("A{$r}:{$derniereCol}{$r}")->getFill()
            ->setFillType(Fill::FILL_SOLID)
            ->getStartColor()->setARGB('FFF0F0F0');
        $debutTableau = $r;
        $r++;

        $lignes = $donnees['lignes'] ?? [];
        if ($lignes === []) {
            $vide = ($donnees['situationFiltre'] ?? 'defaut') === 'a_jour'
                ? 'Aucun poste à jour pour les mois contrôlés.'
                : 'Tous les postes ont versé la retenue FNL pour les mois contrôlés.';
            $sheet->setCellValue("A{$r}", $vide);
            $sheet->mergeCells("A{$r}:{$derniereCol}{$r}");
            $r++;
        }

        foreach ($lignes as $ligne) {
            if (($ligne['type'] ?? '') === 'section') {
                $sheet->setCellValue("A{$r}", (string) $ligne['libelle']);
                $sheet->mergeCells("A{$r}:{$derniereCol}{$r}");
                $sheet->getStyle("A{$r}:{$derniereCol}{$r}")->getFont()->setBold(true);
                $sheet->getStyle("A{$r}:{$derniereCol}{$r}")->getFill()
                    ->setFillType(Fill::FILL_SOLID)
                    ->getStartColor()->setARGB('FFCFE8F3');
                $sheet->getStyle("A{$r}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            } else {
                $sheet->fromArray([[
                    (string) ($ligne['superieur'] ?? ''),
                    (string) ($ligne['libelle'] ?? ''),
                    !empty($ligne['est_rp']) ? 'RP' : 'Poste supérieur',
                    '',
                    (int) ($ligne['nb_verses'] ?? 0).' / '.(int) ($ligne['nb_attendus'] ?? 0),
                    (string) ($ligne['situation_libelle'] ?? ''),
                ]], null, "A{$r}");
                $sheet->setCellValue("D{$r}", self::etatMoisRichText($ligne['etat_mois'] ?? []));
            }
            $r++;
        }

        $finTableau = $r - 1;

        $sheet->getStyle("A{$debutTableau}:{$derniereCol}{$finTableau}")
            ->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
        $sheet->getStyle("A{$debutTableau}:{$derniereCol}{$finTableau}")
            ->getAlignment()->setWrapText(true)->setVertical(Alignment::VERTICAL_CENTER);

        $sheet->getColumnDimension('A')->setWidth(28);
        $sheet->getColumnDimension('B')->setWidth(28);
        $sheet->getColumnDimension('C')->setWidth(18);
        $sheet->getColumnDimension('D')->setWidth(55);
        $sheet->getColumnDimension('E')->setWidth(12);
        $sheet->getColumnDimension('F')->setWidth(22);

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /**
     * État des mois contrôlés sous forme de texte enrichi : mois versés en vert,
     * mois non envoyés en orange, mois rejetés en rouge.
     *
     * @param  array<int, array{libelle:string, etat:string}>  $etatMois
     */
    private static function etatMoisRichText(array $etatMois): RichText
    {
        $rich = new RichText();
        $dernier = count($etatMois) - 1;

        foreach (array_values($etatMois) as $i => $mois) {
            $libelle = (string) $mois['libelle'].($mois['etat'] === 'rejete' ? ' (rejeté)' : '');
            if ($i < $dernier) {
                $libelle .= ', ';
            }

            [$couleur, $gras] = match ($mois['etat']) {
                'verse' => ['FF1E7E34', false],
                'rejete' => ['FFC0392B', true],
                default => ['FFB35C00', true],
            };

            $run = $rich->createTextRun($libelle);
            $run->getFont()->setColor(new Color($couleur))->setBold($gras);
        }

        return $rich;
    }

    private static function ligneCentree($sheet, int $ligne, string $derniereCol, int $taille, bool $gras): void
    {
        $sheet->mergeCells("A{$ligne}:{$derniereCol}{$ligne}");
        $style = $sheet->getStyle("A{$ligne}");
        $style->getFont()->setSize($taille)->setBold($gras);
        $style->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
    }
}
