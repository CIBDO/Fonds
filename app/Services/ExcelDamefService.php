<?php

namespace App\Services;

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExcelDamefService
{
    public function telechargerEtat(array $etat, string $filename): StreamedResponse
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('État consolidé');

        $sheet->setCellValue('A1', 'MINISTERE DE L\'ECONOMIE ET DES FINANCES');
        $sheet->setCellValue('A2', 'DIRECTION GENERALE DU TRESOR ET DE LA COMPTABILITE PUBLIQUE');
        $sheet->setCellValue('A3', ($etat['titre'] ?? '') . ' — ' . ($etat['periode_libelle'] ?? $etat['mois_libelle'] ?? ''));
        $sheet->setCellValue('A4', '(' . ($etat['unite'] ?? '') . ') — ' . ($etat['programme']->libelle ?? ''));
        if (!empty($etat['situation_au'])) {
            $sheet->setCellValue('A5', 'SITUATION AU ' . $etat['situation_au']);
        }

        $colIndex = 2;
        $headerRow = 7;
        $sheet->setCellValue('A' . $headerRow, 'RUBRIQUES');
        foreach ($etat['colonnes'] as $colonne) {
            $sheet->setCellValue($this->col($colIndex) . $headerRow, $colonne['label']);
            $colIndex++;
        }
        $totalColIndex = $colIndex;
        $obsColIndex = $colIndex + 1;
        $sheet->setCellValue($this->col($totalColIndex) . $headerRow, 'Total');
        $sheet->setCellValue($this->col($obsColIndex) . $headerRow, 'Observations');

        $row = $headerRow + 1;
        foreach ($etat['lignes'] as $ligne) {
            $indent = str_repeat('  ', (int) ($ligne['niveau'] ?? 0));
            $sheet->setCellValue('A' . $row, $indent . $ligne['libelle']);
            $c = 2;
            foreach ($etat['colonnes'] as $colonne) {
                $sheet->setCellValue($this->col($c) . $row, $ligne['valeurs'][$colonne['id']] ?? 0);
                $c++;
            }
            $sheet->setCellValue($this->col($totalColIndex) . $row, $ligne['total'] ?? 0);
            $sheet->setCellValue($this->col($obsColIndex) . $row, $ligne['observation'] ?? '');

            if (in_array($ligne['style'] ?? '', ['total', 'marge', 'titre'], true)) {
                $sheet->getStyle('A' . $row . ':' . $this->col($obsColIndex) . $row)->getFont()->setBold(true);
            }
            if (($ligne['style'] ?? '') === 'marge') {
                $sheet->getStyle('A' . $row . ':' . $this->col($obsColIndex) . $row)
                    ->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('FFF3CD');
            }
            $row++;
        }

        $this->stylerTableau($sheet, $headerRow, $row - 1, $obsColIndex);

        // Annexes sur des feuilles séparées
        foreach ($etat['annexes_export'] ?? [] as $annexe) {
            $title = substr($annexe['type']->libelle ?? 'Annexe', 0, 31);
            $asheet = $spreadsheet->createSheet();
            $asheet->setTitle($title);
            $asheet->setCellValue('A1', $annexe['type']->libelle);
            $asheet->setCellValue('A2', ($etat['programme']->libelle ?? '') . ' — ' . ($etat['periode_libelle'] ?? $etat['mois_libelle'] ?? ''));

            $aHeader = 4;
            $asheet->setCellValue('A' . $aHeader, 'Désignation');
            $ci = 2;
            $colMeta = [];
            foreach ($etat['colonnes'] as $colonne) {
                foreach ($annexe['colonnes'] as $acol) {
                    $label = $colonne['label'] . ' / ' . $acol->libelle;
                    $asheet->setCellValue($this->col($ci) . $aHeader, $label);
                    $colMeta[] = ['situation_id' => $colonne['id'], 'code' => $acol->code, 'type' => $acol->type_donnee];
                    $ci++;
                }
            }

            $ar = $aHeader + 1;
            foreach ($annexe['lignes'] as $ligne) {
                $asheet->setCellValue('A' . $ar, $ligne['libelle']);
                $ci = 2;
                foreach ($colMeta as $meta) {
                    $val = $ligne['valeurs'][$meta['situation_id']][$meta['code']] ?? ($meta['type'] === 'texte' ? '' : 0);
                    $asheet->setCellValue($this->col($ci) . $ar, $val);
                    $ci++;
                }
                $ar++;
            }
            $this->stylerTableau($asheet, $aHeader, max($aHeader, $ar - 1), max(2, $ci - 1));
            $asheet->getColumnDimension('A')->setWidth(45);
        }

        $spreadsheet->setActiveSheetIndex(0);

        return response()->streamDownload(function () use ($spreadsheet) {
            (new Xlsx($spreadsheet))->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    private function stylerTableau($sheet, int $headerRow, int $lastRow, int $lastColIndex): void
    {
        if ($lastRow < $headerRow) {
            return;
        }
        $lastCol = $this->col($lastColIndex);
        $sheet->getStyle('A' . $headerRow . ':' . $lastCol . $headerRow)->getFont()->setBold(true);
        $sheet->getStyle('A' . $headerRow . ':' . $lastCol . $headerRow)
            ->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('E7E9ED');
        $sheet->getStyle('A' . $headerRow . ':' . $lastCol . $lastRow)
            ->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
        $sheet->getColumnDimension('A')->setWidth(55);
        for ($i = 2; $i <= $lastColIndex; $i++) {
            $sheet->getColumnDimension($this->col($i))->setWidth(14);
            $sheet->getStyle($this->col($i) . ($headerRow + 1) . ':' . $this->col($i) . $lastRow)
                ->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        }
    }

    private function col(int $index): string
    {
        $name = '';
        while ($index > 0) {
            $mod = ($index - 1) % 26;
            $name = chr(65 + $mod) . $name;
            $index = intdiv($index - 1, 26);
        }

        return $name;
    }
}
