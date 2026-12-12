<?php

namespace App\Services;

use App\Models\AnnexeTypeDamef;
use App\Models\ParametreDamef;
use App\Models\ProgrammeDamef;
use App\Models\RubriqueDamef;
use App\Models\SituationDamef;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class DamefEtatService
{
    public function __construct(
        private DamefCalculService $calcul,
        private DamefAnnexeCalculService $annexeCalcul
    ) {
    }

    /**
     * Construit l'état consolidé pour un programme entre deux dates.
     *
     * @return array<string, mixed>
     */
    public function construireEtat(
        int $programmeId,
        string $dateDebut,
        string $dateFin,
        bool $publieesUniquement = true
    ): array {
        $debut = Carbon::parse($dateDebut)->startOfDay();
        $fin = Carbon::parse($dateFin)->endOfDay();

        if ($fin->lt($debut)) {
            [$debut, $fin] = [$fin->copy()->startOfDay(), $debut->copy()->endOfDay()];
        }

        $programme = ProgrammeDamef::findOrFail($programmeId);
        $rubriques = RubriqueDamef::query()->where('actif', true)->orderBy('ordre')->get();
        $niveaux = $this->calcul->niveaux($rubriques);

        $query = SituationDamef::query()
            ->where('programme_id', $programmeId)
            ->whereDate('date_situation', '>=', $debut->toDateString())
            ->whereDate('date_situation', '<=', $fin->toDateString())
            ->orderBy('date_situation');

        if ($publieesUniquement) {
            $query->where('statut', 'publie');
        }

        /** @var Collection<int, SituationDamef> $situations */
        $situations = $query->with(['valeurs', 'annexesLignes.valeurs', 'annexesLignes.catalogue', 'annexesLignes.type'])->get();

        $colonnes = $situations->map(fn (SituationDamef $s) => [
            'id' => $s->id,
            'date' => $s->date_situation->format('Y-m-d'),
            'label' => $s->date_situation->format('d/m/Y'),
            'statut' => $s->statut,
        ])->values()->all();

        $matrice = [];
        $observations = [];
        $totauxRubrique = [];

        foreach ($situations as $situation) {
            $calc = $this->calcul->calculerSituation($situation, $rubriques);
            foreach ($rubriques as $rubrique) {
                $montant = $calc['par_id'][$rubrique->id] ?? 0.0;
                $matrice[$rubrique->id][$situation->id] = $montant;
                $totauxRubrique[$rubrique->id] = ($totauxRubrique[$rubrique->id] ?? 0) + $montant;
            }
            foreach ($situation->valeurs as $valeur) {
                if ($valeur->observation) {
                    $observations[$valeur->rubrique_id] = $valeur->observation;
                }
            }
        }

        $lignes = $rubriques
            ->filter(fn (RubriqueDamef $r) => $r->afficher_dans_etat)
            ->map(function (RubriqueDamef $r) use ($matrice, $totauxRubrique, $observations, $niveaux, $colonnes) {
                $valeurs = [];
                foreach ($colonnes as $col) {
                    $valeurs[$col['id']] = $matrice[$r->id][$col['id']] ?? 0.0;
                }

                return [
                    'id' => $r->id,
                    'code' => $r->code,
                    'libelle' => $r->libelle,
                    'type_ligne' => $r->type_ligne,
                    'style' => $r->style,
                    'niveau' => $niveaux[$r->id] ?? 0,
                    'saisie' => $r->estSaisissable(),
                    'valeurs' => $valeurs,
                    'total' => $totauxRubrique[$r->id] ?? 0.0,
                    'observation' => $observations[$r->id] ?? null,
                ];
            })
            ->values()
            ->all();

        $annexesTypes = AnnexeTypeDamef::actifs()->with(['colonnes', 'catalogue'])->get();
        $annexes = [];
        $annexesExport = [];
        foreach ($annexesTypes as $type) {
            $annexes[] = [
                'type' => $type,
                'par_situation' => $situations->mapWithKeys(function (SituationDamef $s) use ($type) {
                    $lignesAnnexe = $s->annexesLignes->where('annexe_type_id', $type->id)->values();

                    return [$s->id => $lignesAnnexe];
                })->all(),
            ];
            $annexesExport[] = $this->annexeCalcul->construireExportAnnexe($type, $situations);
        }

        $periodeLibelle = 'Du '.$debut->format('d/m/Y').' au '.$fin->format('d/m/Y');

        return [
            'programme' => $programme,
            'date_debut' => $debut->toDateString(),
            'date_fin' => $fin->toDateString(),
            'periode_libelle' => $periodeLibelle,
            'annee' => (int) $fin->format('Y'),
            'mois' => (int) $fin->format('n'),
            'mois_libelle' => $periodeLibelle,
            'titre' => ParametreDamef::getValeur('titre_etat', "PLAN DE TRESORERIE DE L'ETAT"),
            'sous_titre' => ParametreDamef::getValeur('sous_titre', 'MEF / DGTCP'),
            'unite' => ParametreDamef::getValeur('unite_libelle', 'millions de francs CFA'),
            'colonnes' => $colonnes,
            'lignes' => $lignes,
            'situations' => $situations,
            'annexes' => $annexes,
            'annexes_export' => $annexesExport,
            'situation_au' => $colonnes ? end($colonnes)['label'] : null,
        ];
    }
}
