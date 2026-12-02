<?php

namespace App\Console\Commands;

use App\Models\DeclarationPcs;
use App\Models\Poste;
use App\Services\ReversementPcsService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class RegulariserReversementsPcs extends Command
{
    protected $signature = 'pcs:regulariser-reversements {--dry-run : Afficher les corrections sans les appliquer}';

    protected $description = 'Aligne le reversement PCS des postes dont l\'ACCD reverse (ex. RGF) sur les règlements validés, et signale les autres incohérences.';

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');

        $groupes = DB::table('destockages_pcs_postes as dp')
            ->join('destockages_pcs as d', 'd.id', '=', 'dp.destockage_pcs_id')
            ->where('d.statut', 'valide')
            ->whereNotNull('dp.poste_id')
            ->groupBy('dp.poste_id', 'd.programme', 'd.periode_mois', 'd.periode_annee')
            ->select('dp.poste_id', 'd.programme', 'd.periode_mois', 'd.periode_annee', DB::raw('SUM(dp.montant_destocke) as destocke'))
            ->orderBy('d.periode_annee')->orderBy('d.periode_mois')
            ->get();

        $corriges = 0;
        $anomalies = [];

        foreach ($groupes as $g) {
            $poste = Poste::find($g->poste_id);
            $declaration = DeclarationPcs::where('poste_id', $g->poste_id)
                ->whereNull('bureau_douane_id')
                ->where('programme', $g->programme)
                ->where('mois', $g->periode_mois)
                ->where('annee', $g->periode_annee)
                ->where('statut', 'valide')
                ->first();

            $reverse = (float) ($declaration->montant_reversement ?? 0);
            $destocke = (float) $g->destocke;

            if ($reverse >= $destocke) {
                continue;
            }

            $libelle = sprintf('%s %s %02d/%d : reversé %s < réglé %s',
                $poste->nom ?? $g->poste_id, $g->programme, $g->periode_mois, $g->periode_annee,
                number_format($reverse, 0, ',', ' '), number_format($destocke, 0, ',', ' '));

            if ($poste && $poste->reversement_par_acct) {
                $this->line(($dryRun ? '[simulation] ' : '[corrigé] ').$libelle);
                if (!$dryRun) {
                    ReversementPcsService::aligner((int) $g->poste_id, $g->programme, (int) $g->periode_mois, (int) $g->periode_annee);
                }
                $corriges++;
            } else {
                $anomalies[] = $libelle;
            }
        }

        $this->info(($dryRun ? 'Simulation : ' : '').$corriges.' reversement(s) '.($dryRun ? 'à corriger.' : 'aligné(s) sur les règlements.'));

        if ($anomalies !== []) {
            $this->warn(count($anomalies).' anomalie(s) sur des postes standards (non modifiées, à traiter manuellement) :');
            foreach ($anomalies as $a) {
                $this->line(' - '.$a);
            }
        }

        return self::SUCCESS;
    }
}
