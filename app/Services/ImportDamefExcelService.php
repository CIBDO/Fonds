<?php

namespace App\Services;

use App\Models\AnnexeCatalogueDamef;
use App\Models\AnnexeLigneDamef;
use App\Models\AnnexeTypeDamef;
use App\Models\AnnexeValeurDamef;
use App\Models\ProgrammeDamef;
use App\Models\RubriqueDamef;
use App\Models\SituationDamef;
use App\Models\ValeurDamef;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class ImportDamefExcelService
{
    public function __construct(private DamefCalculService $calcul)
    {
    }

    /**
     * Importe un classeur type « Tableau de suivi du programme.xlsx ».
     *
     * @return array{situations: int, valeurs: int, annexes: int, ignores: array<int, string>, dates: array<int, string>}
     */
    public function importer(
        UploadedFile|string $file,
        int $programmeId,
        int $userId,
        bool $publier = false
    ): array {
        ProgrammeDamef::findOrFail($programmeId);

        $path = $file instanceof UploadedFile ? $file->getRealPath() : $file;
        $spreadsheet = IOFactory::load($path);
        $sheet = $spreadsheet->getActiveSheet();

        $rubriques = RubriqueDamef::where('actif', true)->orderBy('ordre')->get();
        $indexRubriques = $this->indexerRubriques($rubriques);

        $header = $this->detecterEnteteDates($sheet);
        if (!$header['row'] || empty($header['dates'])) {
            throw new \RuntimeException('Impossible de détecter la ligne des dates (entête) dans le fichier Excel.');
        }

        $result = [
            'situations' => 0,
            'valeurs' => 0,
            'annexes' => 0,
            'ignores' => [],
            'dates' => array_values(array_map(fn ($d) => $d['iso'], $header['dates'])),
        ];

        DB::transaction(function () use ($sheet, $header, $indexRubriques, $rubriques, $programmeId, $userId, $publier, &$result) {
            $situationsParCol = [];

            foreach ($header['dates'] as $col => $meta) {
                $date = Carbon::parse($meta['iso']);
                $situation = SituationDamef::updateOrCreate(
                    [
                        'programme_id' => $programmeId,
                        'date_situation' => $date->toDateString(),
                    ],
                    [
                        'annee' => (int) $date->year,
                        'mois' => (int) $date->month,
                        'saisi_par' => $userId,
                        'observation_generale' => 'Import Excel',
                        'statut' => $publier ? 'publie' : 'brouillon',
                        'publie_par' => $publier ? $userId : null,
                        'publie_at' => $publier ? now() : null,
                    ]
                );
                if ($situation->wasRecentlyCreated) {
                    $result['situations']++;
                }
                $situationsParCol[$col] = $situation;
            }

            $maxRow = (int) $sheet->getHighestRow();
            $section = 'plan'; // plan|instances|recouvrement|reserves

            for ($r = $header['row'] + 1; $r <= $maxRow; $r++) {
                $libelleBrut = trim((string) $sheet->getCell('A' . $r)->getCalculatedValue());
                if ($libelleBrut === '') {
                    continue;
                }

                $norm = $this->normaliser($libelleBrut);
                $nouvelleSection = $this->detecterSection($norm);
                if ($nouvelleSection) {
                    $section = $nouvelleSection;
                    continue;
                }

                if ($section === 'plan') {
                    $this->importerLignePlan(
                        $sheet, $r, $libelleBrut, $norm, $indexRubriques, $header, $situationsParCol, $result
                    );
                    continue;
                }

                if ($section === 'instances') {
                    $this->importerLigneInstances($sheet, $r, $libelleBrut, $norm, $header, $situationsParCol, $result);
                    continue;
                }

                if ($section === 'recouvrement') {
                    $this->importerLigneRecouvrement($sheet, $r, $libelleBrut, $norm, $header, $situationsParCol, $result);
                    continue;
                }

                if ($section === 'reserves') {
                    $this->importerLigneReserves($sheet, $r, $libelleBrut, $norm, $header, $situationsParCol, $result);
                }
            }

            // Préparer catalogues manquants pour les situations créées
            foreach ($situationsParCol as $situation) {
                $this->assurerLignesCatalogue($situation);
            }
        });

        return $result;
    }

    /**
     * Prévisualise le mapping sans écrire.
     *
     * @return array{dates: array, matches: array, unmatched: array}
     */
    public function previsualiser(UploadedFile|string $file): array
    {
        $path = $file instanceof UploadedFile ? $file->getRealPath() : $file;
        $sheet = IOFactory::load($path)->getActiveSheet();
        $rubriques = RubriqueDamef::where('actif', true)->orderBy('ordre')->get();
        $index = $this->indexerRubriques($rubriques);
        $header = $this->detecterEnteteDates($sheet);

        $matches = [];
        $unmatched = [];
        $maxRow = (int) $sheet->getHighestRow();
        $section = 'plan';

        for ($r = ($header['row'] ?? 6) + 1; $r <= $maxRow; $r++) {
            $lib = trim((string) $sheet->getCell('A' . $r)->getCalculatedValue());
            if ($lib === '') {
                continue;
            }
            $norm = $this->normaliser($lib);
            $sec = $this->detecterSection($norm);
            if ($sec) {
                $section = $sec;
                continue;
            }
            if ($section !== 'plan') {
                continue;
            }
            $rub = $this->trouverRubrique($norm, $index);
            if ($rub && $rub->estSaisissable()) {
                $matches[] = ['ligne' => $r, 'excel' => $lib, 'code' => $rub->code, 'id' => $rub->id];
            } elseif ($rub) {
                // calcul/groupe : ignoré volontairement
            } else {
                $unmatched[] = ['ligne' => $r, 'excel' => $lib];
            }
        }

        return [
            'dates' => array_values(array_map(fn ($d) => $d['iso'], $header['dates'] ?? [])),
            'matches' => $matches,
            'unmatched' => $unmatched,
        ];
    }

    private function importerLignePlan(
        Worksheet $sheet,
        int $r,
        string $libelleBrut,
        string $norm,
        array $indexRubriques,
        array $header,
        array $situationsParCol,
        array &$result
    ): void {
        $rubrique = $this->trouverRubrique($norm, $indexRubriques);
        if (!$rubrique) {
            $result['ignores'][] = "L{$r}: {$libelleBrut}";
            return;
        }
        if (!$rubrique->estSaisissable()) {
            return; // totaux recalculés
        }

        $obsCol = $header['obs_col'] ?? null;
        $observation = $obsCol ? trim((string) $sheet->getCell($obsCol . $r)->getCalculatedValue()) : null;

        foreach ($header['dates'] as $col => $meta) {
            $raw = $sheet->getCell($col . $r)->getCalculatedValue();
            if ($raw === null || $raw === '') {
                continue;
            }
            $montant = is_numeric($raw) ? (float) $raw : 0.0;
            $situation = $situationsParCol[$col];
            ValeurDamef::updateOrCreate(
                ['situation_id' => $situation->id, 'rubrique_id' => $rubrique->id],
                ['montant' => $montant, 'observation' => $observation ?: null]
            );
            $result['valeurs']++;
        }
    }

    private function importerLigneInstances(
        Worksheet $sheet,
        int $r,
        string $libelleBrut,
        string $norm,
        array $header,
        array $situationsParCol,
        array &$result
    ): void {
        if (in_array($norm, ['designation', 'montant', 'total'], true)) {
            return;
        }
        $type = AnnexeTypeDamef::where('code', 'instances')->first();
        if (!$type) {
            return;
        }
        $colMontant = $type->colonnes()->where('code', 'montant')->first();
        if (!$colMontant) {
            return;
        }

        foreach ($header['dates'] as $col => $meta) {
            $raw = $sheet->getCell($col . $r)->getCalculatedValue();
            if ($raw === null || $raw === '' || !is_numeric($raw) || (float) $raw == 0.0) {
                continue;
            }
            $situation = $situationsParCol[$col];
            $ligne = AnnexeLigneDamef::firstOrCreate(
                [
                    'situation_id' => $situation->id,
                    'annexe_type_id' => $type->id,
                    'libelle_libre' => $libelleBrut,
                ],
                ['ordre' => $r, 'catalogue_id' => null]
            );
            AnnexeValeurDamef::updateOrCreate(
                ['ligne_id' => $ligne->id, 'colonne_id' => $colMontant->id],
                ['valeur_nombre' => (float) $raw, 'valeur_texte' => null]
            );
            $result['annexes']++;
        }
    }

    private function importerLigneRecouvrement(
        Worksheet $sheet,
        int $r,
        string $libelleBrut,
        string $norm,
        array $header,
        array $situationsParCol,
        array &$result
    ): void {
        if (str_contains($norm, 'total ressources') || $norm === 'rubriques') {
            return;
        }
        $type = AnnexeTypeDamef::where('code', 'recouvrement')->first();
        if (!$type) {
            return;
        }

        // Colonnes B=prévisions, C=réalisations typiquement après entête
        $prev = $sheet->getCell('B' . $r)->getCalculatedValue();
        $real = $sheet->getCell('C' . $r)->getCalculatedValue();
        if (!is_numeric($prev) && !is_numeric($real)) {
            return;
        }

        $catalogue = AnnexeCatalogueDamef::where('annexe_type_id', $type->id)
            ->get()
            ->first(fn ($c) => $this->normaliser($c->libelle) === $norm || $this->normaliser((string) $c->code) === $norm);

        // Appliquer sur la dernière situation (recouvrement souvent hors grille journalière)
        $situation = collect($situationsParCol)->last();
        if (!$situation) {
            return;
        }

        $ligne = AnnexeLigneDamef::firstOrCreate(
            [
                'situation_id' => $situation->id,
                'annexe_type_id' => $type->id,
                'catalogue_id' => $catalogue?->id,
                'libelle_libre' => $catalogue ? null : $libelleBrut,
            ],
            ['ordre' => $r]
        );

        foreach ($type->colonnes as $colonne) {
            if ($colonne->type_donnee === 'calcul') {
                continue;
            }
            $val = null;
            if ($colonne->code === 'previsions') {
                $val = is_numeric($prev) ? (float) $prev : 0;
            } elseif ($colonne->code === 'realisations') {
                $val = is_numeric($real) ? (float) $real : 0;
            }
            if ($val === null) {
                continue;
            }
            AnnexeValeurDamef::updateOrCreate(
                ['ligne_id' => $ligne->id, 'colonne_id' => $colonne->id],
                ['valeur_nombre' => $val, 'valeur_texte' => null]
            );
            $result['annexes']++;
        }
    }

    private function importerLigneReserves(
        Worksheet $sheet,
        int $r,
        string $libelleBrut,
        string $norm,
        array $header,
        array $situationsParCol,
        array &$result
    ): void {
        if (in_array($norm, ['designation', 'montant', 'observations', 'total'], true)) {
            return;
        }
        $type = AnnexeTypeDamef::where('code', 'reserves')->first();
        if (!$type) {
            return;
        }
        $montant = $sheet->getCell('B' . $r)->getCalculatedValue();
        if (!is_numeric($montant)) {
            return;
        }
        $obs = trim((string) $sheet->getCell('D' . $r)->getCalculatedValue());

        $catalogue = AnnexeCatalogueDamef::where('annexe_type_id', $type->id)
            ->get()
            ->first(fn ($c) => Str::contains($norm, $this->normaliser($c->libelle))
                || $this->normaliser($c->libelle) === $norm);

        $situation = collect($situationsParCol)->last();
        if (!$situation) {
            return;
        }

        $ligne = AnnexeLigneDamef::firstOrCreate(
            [
                'situation_id' => $situation->id,
                'annexe_type_id' => $type->id,
                'catalogue_id' => $catalogue?->id,
                'libelle_libre' => $catalogue ? null : $libelleBrut,
            ],
            ['ordre' => $r]
        );

        foreach ($type->colonnes as $colonne) {
            if ($colonne->code === 'montant') {
                AnnexeValeurDamef::updateOrCreate(
                    ['ligne_id' => $ligne->id, 'colonne_id' => $colonne->id],
                    ['valeur_nombre' => (float) $montant, 'valeur_texte' => null]
                );
                $result['annexes']++;
            }
            if ($colonne->code === 'observation' && $obs !== '') {
                AnnexeValeurDamef::updateOrCreate(
                    ['ligne_id' => $ligne->id, 'colonne_id' => $colonne->id],
                    ['valeur_texte' => $obs, 'valeur_nombre' => null]
                );
            }
        }
    }

    private function assurerLignesCatalogue(SituationDamef $situation): void
    {
        $types = AnnexeTypeDamef::where('mode', 'lignes_catalogue')->where('actif', true)
            ->with(['catalogue' => fn ($q) => $q->where('actif', true)])->get();
        foreach ($types as $type) {
            foreach ($type->catalogue as $item) {
                AnnexeLigneDamef::firstOrCreate(
                    [
                        'situation_id' => $situation->id,
                        'annexe_type_id' => $type->id,
                        'catalogue_id' => $item->id,
                    ],
                    ['ordre' => $item->ordre, 'libelle_libre' => null]
                );
            }
        }
    }

    private function detecterEnteteDates(Worksheet $sheet): array
    {
        $highestCol = $sheet->getHighestColumn();
        $highestColIndex = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::columnIndexFromString($highestCol);

        for ($r = 1; $r <= 15; $r++) {
            $dates = [];
            $obsCol = null;
            $seenIso = [];
            for ($c = 2; $c <= $highestColIndex; $c++) {
                $col = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($c);
                $cell = $sheet->getCell($col . $r);
                $val = $cell->getValue();
                $label = strtolower(trim((string) $cell->getCalculatedValue()));

                if (in_array($label, ['total', 'observations', 'observation'], true) || str_contains($label, 'observation')) {
                    if (str_contains($label, 'observation')) {
                        $obsCol = $col;
                    }
                    continue;
                }

                // Ignorer les formules d'en-tête (souvent des copies sans vraie date)
                if (is_string($val) && str_starts_with($val, '=')) {
                    continue;
                }

                $iso = $this->parserDateCellule($val, $cell->getCalculatedValue());
                if (!$iso) {
                    continue;
                }
                // Une seule colonne par date (évite les doublons K–P du modèle Excel)
                if (isset($seenIso[$iso])) {
                    continue;
                }
                $seenIso[$iso] = true;
                $dates[$col] = ['iso' => $iso, 'raw' => $val];
            }
            if (count($dates) >= 2) {
                return ['row' => $r, 'dates' => $dates, 'obs_col' => $obsCol];
            }
        }

        return ['row' => null, 'dates' => [], 'obs_col' => null];
    }

    private function parserDateCellule(mixed $val, mixed $calculated): ?string
    {
        if (is_numeric($val) && (float) $val > 20000 && (float) $val < 80000) {
            try {
                return Carbon::instance(ExcelDate::excelToDateTimeObject((float) $val))->toDateString();
            } catch (\Throwable) {
            }
        }
        $text = trim((string) $calculated);
        if ($text === '') {
            return null;
        }
        foreach (['d/m/Y', 'd-m-Y', 'Y-m-d', 'd/m/y'] as $fmt) {
            try {
                $d = Carbon::createFromFormat($fmt, $text);
                if ($d !== false) {
                    return $d->toDateString();
                }
            } catch (\Throwable) {
            }
        }
        try {
            return Carbon::parse($text)->toDateString();
        } catch (\Throwable) {
            return null;
        }
    }

    private function detecterSection(string $norm): ?string
    {
        if (str_contains($norm, 'apurement des instances') || str_contains($norm, 'annexe apurement')) {
            return 'instances';
        }
        if (str_contains($norm, 'suivi du recouvrement') || str_contains($norm, 'total ressources')) {
            // "total ressources" is inside section — only header switches
            if (str_contains($norm, 'suivi du recouvrement')) {
                return 'recouvrement';
            }
        }
        if (str_contains($norm, 'situation des reserves') || $norm === 'i situation des reserves') {
            return 'reserves';
        }
        return null;
    }

    /**
     * @return array<string, RubriqueDamef>
     */
    private function indexerRubriques($rubriques): array
    {
        $index = [];
        foreach ($rubriques as $rubrique) {
            $index[$this->normaliser($rubrique->libelle)] = $rubrique;
            $index[$this->normaliser($rubrique->code)] = $rubrique;
            // Variantes sans préfixe A-/B-/chiffres
            $alt = preg_replace('/^[a-z0-9]+\s*[-–.)]+\s*/i', '', $rubrique->libelle) ?? $rubrique->libelle;
            $index[$this->normaliser($alt)] = $rubrique;
        }
        return $index;
    }

    private function trouverRubrique(string $norm, array $index): ?RubriqueDamef
    {
        // Alias orthographiques fréquents du fichier Excel
        $aliases = [
            'pimes heures supplementaires' => 'primes heures supplementaires',
            'solde disponible a arbitrer c d e f' => 'solde disponible a arbitrer c d f',
        ];
        $norm = $aliases[$norm] ?? $norm;

        if (isset($index[$norm])) {
            return $index[$norm];
        }

        // Contient / est contenu
        $best = null;
        $bestScore = 0;
        foreach ($index as $key => $rubrique) {
            if ($key === '' || strlen($key) < 4) {
                continue;
            }
            if (str_contains($norm, $key) || str_contains($key, $norm)) {
                $score = min(strlen($key), strlen($norm));
                if ($score > $bestScore) {
                    $bestScore = $score;
                    $best = $rubrique;
                }
            }
        }
        if ($bestScore >= 8) {
            return $best;
        }

        // Similarité (typos type Pimes/Primes)
        $best = null;
        $bestPct = 0.0;
        foreach ($index as $key => $rubrique) {
            if ($key === '' || abs(strlen($key) - strlen($norm)) > 8) {
                continue;
            }
            similar_text($norm, $key, $pct);
            if ($pct > $bestPct) {
                $bestPct = $pct;
                $best = $rubrique;
            }
        }

        return $bestPct >= 88.0 ? $best : null;
    }

    private function normaliser(string $text): string
    {
        $text = Str::lower(trim($text));
        $text = Str::ascii($text);
        $text = preg_replace('/\s+/', ' ', $text) ?? $text;
        $text = preg_replace('/[^\p{L}\p{N}\s]/u', ' ', $text) ?? $text;
        $text = preg_replace('/\s+/', ' ', $text) ?? $text;
        return trim($text);
    }
}
