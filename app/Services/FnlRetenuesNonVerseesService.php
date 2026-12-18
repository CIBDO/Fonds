<?php

namespace App\Services;

use App\Models\PaiementFnl;
use App\Models\Poste;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class FnlRetenuesNonVerseesService
{
    public const MAX_MOIS = 60;

    public const SITUATION_DEFAUT = 'defaut';

    /**
     * Situations proposées par le filtre d'affichage.
     *
     * @var array<int, string>
     */
    public const SITUATIONS = ['defaut', 'a_jour', 'tous'];

    /**
     * Entités hors circuit de versement FNL (pas des postes comptables).
     *
     * @var array<int, string>
     */
    private const POSTES_HORS_FNL = [
        'ACCD',
        'ACCT',
        'ADMIN',
        'CIFP',
        'CORRESPONDANT INFORMATIQUE',
        'DAMEF',
        'DIRECTION',
        'DIRECTION GENERALE',
    ];

    /**
     * Construit l'état des postes n'ayant pas versé la retenue FNL
     * pour chaque mois couvert par la plage de dates.
     *
     * Un versement est considéré effectué dès qu'un paiement soumis
     * ou validé existe pour le poste et le mois. Un paiement rejeté
     * reste un défaut de versement.
     *
     * @return array<string, mixed>
     */
    public function construire(Request $request): array
    {
        [$dateDebut, $dateFin] = $this->resoudrePeriode($request);
        $periodes = $this->periodesCouvertes($dateDebut, $dateFin);

        $posteFiltre = null;
        if ($request->filled('poste_id')) {
            $posteFiltre = Poste::with(['parent', 'recettesPerceptions'])->find($request->integer('poste_id'));
            if (!$posteFiltre) {
                throw ValidationException::withMessages([
                    'poste_id' => 'Le poste sélectionné est introuvable.',
                ]);
            }
            if (!$this->posteEstSoumisAuFnl($posteFiltre)) {
                throw ValidationException::withMessages([
                    'poste_id' => 'Ce poste n\'est pas soumis au versement de la retenue FNL.',
                ]);
            }
        }

        $situationFiltre = (string) $request->input('situation', self::SITUATION_DEFAUT);
        if (!in_array($situationFiltre, self::SITUATIONS, true)) {
            $situationFiltre = self::SITUATION_DEFAUT;
        }

        $postes = $this->postesConcernes($posteFiltre);
        $posteIds = $postes->pluck('id')->map(fn ($id) => (int) $id)->all();

        $paiements = $this->paiementsDeLaPeriode($posteIds, $periodes);
        $verses = $this->indexVersements($paiements->whereIn('statut', ['soumis', 'valide']));
        $rejetes = $this->indexVersements($paiements->where('statut', 'rejete'));

        $lignes = [];
        $nbAttendus = $postes->count();
        $nbAJour = 0;
        $nbDefaut = 0;
        $nbMoisManquants = 0;
        $nbAucun = 0;
        $nbPartiel = 0;
        $nbRejete = 0;

        $parRacine = $postes->groupBy(function (Poste $poste) {
            if ($poste->isRp()) {
                return (int) ($poste->parent_id ?? $poste->id);
            }

            return (int) $poste->id;
        });

        $racineIds = $parRacine->keys()->map(fn ($id) => (int) $id)->filter()->values();
        $racines = Poste::query()
            ->whereIn('id', $racineIds->all())
            ->orderBy('nom')
            ->get()
            ->keyBy('id');

        $ordreRacines = $racines->keys()->all();
        foreach ($racineIds as $racineId) {
            if (!$racines->has($racineId)) {
                $ordreRacines[] = $racineId;
            }
        }

        foreach ($ordreRacines as $racineId) {
            $groupe = $parRacine->get($racineId, collect())
                ->sortBy(fn (Poste $p) => [$p->isRp() ? 1 : 0, $p->nom])
                ->values();
            $racine = $racines->get($racineId) ?? $groupe->first();
            if (!$racine) {
                continue;
            }

            $lignesGroupe = [];
            foreach ($groupe as $poste) {
                $manquants = [];
                $etatMois = [];
                $aUnRejet = false;

                foreach ($periodes as $periode) {
                    $cle = $this->cleVersement((int) $poste->id, $periode['mois'], $periode['annee']);

                    if (isset($verses[$cle])) {
                        $etatMois[] = [
                            'libelle' => $periode['libelle'],
                            'etat' => 'verse',
                            'motif_rejet' => null,
                        ];
                        continue;
                    }

                    $rejete = $rejetes[$cle] ?? null;
                    if ($rejete) {
                        $aUnRejet = true;
                    }

                    $etatMois[] = [
                        'libelle' => $periode['libelle'],
                        'etat' => $rejete ? 'rejete' : 'manquant',
                        'motif_rejet' => $rejete?->motif_rejet,
                    ];

                    $manquants[] = [
                        'mois' => $periode['mois'],
                        'annee' => $periode['annee'],
                        'libelle' => $periode['libelle'],
                        'rejete' => $rejete !== null,
                        'motif_rejet' => $rejete?->motif_rejet,
                    ];
                }

                if ($manquants === []) {
                    $nbAJour++;
                    if ($situationFiltre !== self::SITUATION_DEFAUT) {
                        $lignesGroupe[] = $this->construireLigne($poste, $racine, $etatMois, count($periodes), 'a_jour');
                    }
                    continue;
                }

                $nbDefaut++;
                $nbMoisManquants += count($manquants);

                $situation = match (true) {
                    count($manquants) === count($periodes) && $aUnRejet => 'rejete',
                    count($manquants) === count($periodes) => 'aucun',
                    default => 'partiel',
                };

                match ($situation) {
                    'rejete' => $nbRejete++,
                    'aucun' => $nbAucun++,
                    default => $nbPartiel++,
                };

                if ($situationFiltre !== 'a_jour') {
                    $lignesGroupe[] = $this->construireLigne($poste, $racine, $etatMois, count($periodes), $situation);
                }
            }

            if ($lignesGroupe === []) {
                continue;
            }

            $lignes[] = [
                'type' => 'section',
                'libelle' => $racine->intitulePourEntete(),
                'poste_id' => (int) $racine->id,
            ];
            foreach ($lignesGroupe as $ligne) {
                $lignes[] = $ligne;
            }
        }

        $periodeLibelle = 'DU '.$dateDebut->format('d/m/Y').' AU '.$dateFin->format('d/m/Y');
        $moisCouvertsLibelle = collect($periodes)->pluck('libelle')->implode(', ');
        $nomFichier = 'Retenues_FNL_'.match ($situationFiltre) {
            'a_jour' => 'a_jour',
            'tous' => 'situation',
            default => 'non_versees',
        }.'_'.$dateDebut->format('Ymd').'_'.$dateFin->format('Ymd');

        return [
            'dateDebut' => $dateDebut->toDateString(),
            'dateFin' => $dateFin->toDateString(),
            'dateDebutAffiche' => $dateDebut->format('d/m/Y'),
            'dateFinAffiche' => $dateFin->format('d/m/Y'),
            'periodeLibelle' => $periodeLibelle,
            'moisCouverts' => $periodes,
            'moisCouvertsLibelle' => $moisCouvertsLibelle,
            'nbMoisCouverts' => count($periodes),
            'posteFiltre' => $posteFiltre,
            'situationFiltre' => $situationFiltre,
            'titrePage' => match ($situationFiltre) {
                'a_jour' => 'Retenues FNL — postes à jour',
                'tous' => 'Retenues FNL — situation des versements',
                default => 'Retenues FNL non versées',
            },
            'titreEtat' => match ($situationFiltre) {
                'a_jour' => 'RETENUES FNL VERSÉES',
                'tous' => 'RETENUES FNL — SITUATION DES VERSEMENTS',
                default => 'RETENUES FNL NON VERSÉES',
            },
            'postes' => $this->postesPourFiltres(),
            'lignes' => $lignes,
            'nbAttendus' => $nbAttendus,
            'nbAJour' => $nbAJour,
            'nbDefaut' => $nbDefaut,
            'nbMoisManquants' => $nbMoisManquants,
            'nbAucun' => $nbAucun,
            'nbPartiel' => $nbPartiel,
            'nbRejete' => $nbRejete,
            'nomFichier' => $nomFichier,
            'intituleOfficiel' => 'DIRECTION GÉNÉRALE DU TRÉSOR ET DE LA COMPTABILITÉ PUBLIQUE',
            'regionLibelle' => $posteFiltre
                ? ($posteFiltre->isSuperieur()
                    ? $posteFiltre->libelleAffiche().' et ses recettes-perceptions'
                    : $posteFiltre->libelleAffiche())
                : 'Tous les postes',
        ];
    }

    /**
     * @return array{0: Carbon, 1: Carbon}
     */
    public function resoudrePeriode(Request $request): array
    {
        if ($request->filled('date_debut') || $request->filled('date_fin')) {
            if (!$request->filled('date_debut') || !$request->filled('date_fin')) {
                throw ValidationException::withMessages([
                    'date_debut' => 'Indiquez la date de début et la date de fin.',
                ]);
            }

            try {
                $debut = Carbon::parse($request->input('date_debut'))->startOfDay();
                $fin = Carbon::parse($request->input('date_fin'))->startOfDay();
            } catch (\Throwable) {
                throw ValidationException::withMessages([
                    'date_debut' => 'Les dates saisies sont invalides.',
                ]);
            }

            if ($fin->lt($debut)) {
                throw ValidationException::withMessages([
                    'date_fin' => 'La date de fin doit être postérieure ou égale à la date de début.',
                ]);
            }
        } else {
            [$debut, $fin] = $this->periodeParDefaut();
        }

        if ($debut->lt(Carbon::create(2020, 1, 1))) {
            throw ValidationException::withMessages([
                'date_debut' => 'La période commence au plus tôt le 01/01/2020.',
            ]);
        }

        $nbMois = (int) $debut->copy()->startOfMonth()->diffInMonths($fin->copy()->startOfMonth()) + 1;
        if ($nbMois > self::MAX_MOIS) {
            throw ValidationException::withMessages([
                'date_fin' => 'La plage ne peut pas dépasser '.self::MAX_MOIS.' mois.',
            ]);
        }

        return [$debut, $fin];
    }

    /**
     * Par défaut : du 1er janvier jusqu'à la fin du mois précédent
     * (le mois en cours n'est pas encore clos).
     *
     * @return array{0: Carbon, 1: Carbon}
     */
    public function periodeParDefaut(): array
    {
        $fin = Carbon::today()->subMonthNoOverflow()->endOfMonth()->startOfDay();

        return [
            $fin->copy()->startOfYear(),
            $fin,
        ];
    }

    /**
     * @return array<int, array{mois:int, annee:int, libelle:string}>
     */
    private function periodesCouvertes(Carbon $debut, Carbon $fin): array
    {
        $moisList = PaiementFnl::moisList();
        $cursor = $debut->copy()->startOfMonth();
        $limite = $fin->copy()->startOfMonth();
        $periodes = [];

        while ($cursor->lte($limite)) {
            $mois = (int) $cursor->month;
            $annee = (int) $cursor->year;
            $periodes[] = [
                'mois' => $mois,
                'annee' => $annee,
                'libelle' => ($moisList[$mois] ?? (string) $mois).' '.$annee,
            ];
            $cursor->addMonth();
        }

        return $periodes;
    }

    /**
     * @param  array<int, array{libelle:string, etat:string, motif_rejet:?string}>  $etatMois
     * @return array<string, mixed>
     */
    private function construireLigne(Poste $poste, Poste $racine, array $etatMois, int $nbAttendus, string $situation): array
    {
        $nbVerses = count(array_filter($etatMois, fn ($m) => $m['etat'] === 'verse'));

        return [
            'type' => 'ligne',
            'poste' => $poste,
            'poste_id' => (int) $poste->id,
            'libelle' => $poste->libelleAffiche(),
            'est_rp' => $poste->isRp(),
            'superieur' => $poste->isRp() ? ($poste->parent?->libelleAffiche() ?? $racine->libelleAffiche()) : $poste->libelleAffiche(),
            'etat_mois' => $etatMois,
            'nb_verses' => $nbVerses,
            'nb_attendus' => $nbAttendus,
            'situation' => $situation,
            'situation_libelle' => match ($situation) {
                'a_jour' => 'À jour',
                'rejete' => 'Paiement rejeté',
                'aucun' => 'Non à jour',
                default => 'Versement partiel',
            },
        ];
    }

    /**
     * @return Collection<int, Poste>
     */
    private function postesConcernes(?Poste $posteFiltre): Collection
    {
        $postes = Poste::with('parent')
            ->orderByRaw('COALESCE(parent_id, id)')
            ->orderByRaw('CASE WHEN parent_id IS NULL THEN 0 ELSE 1 END')
            ->orderBy('nom')
            ->get()
            ->filter(fn (Poste $poste) => !$this->posteHorsFnl($poste))
            ->values();

        if ($posteFiltre) {
            if ($posteFiltre->isRp()) {
                $postes = $postes->where('id', $posteFiltre->id)->values();
            } else {
                $ids = collect([(int) $posteFiltre->id])
                    ->merge($posteFiltre->recettesPerceptions->pluck('id')->map(fn ($id) => (int) $id))
                    ->unique()
                    ->values()
                    ->all();
                $postes = $postes->whereIn('id', $ids)->values();
            }
        }

        return $postes;
    }

    /**
     * @return Collection<int, Poste>
     */
    public function postesPourFiltres(): Collection
    {
        return Poste::with('parent')
            ->orderBy('type')
            ->orderBy('nom')
            ->get()
            ->filter(fn (Poste $poste) => !$this->posteHorsFnl($poste))
            ->values();
    }

    private function posteEstSoumisAuFnl(Poste $poste): bool
    {
        return !$this->posteHorsFnl($poste);
    }

    /**
     * Un poste est hors circuit FNL s'il figure lui-même parmi les entités
     * administratives exclues, ou, pour une recette-perception, si son poste
     * supérieur en fait partie.
     */
    private function posteHorsFnl(Poste $poste): bool
    {
        if ($this->nomHorsFnl((string) $poste->nom)) {
            return true;
        }

        return $poste->isRp()
            && $poste->parent !== null
            && $this->nomHorsFnl((string) $poste->parent->nom);
    }

    private function nomHorsFnl(string $nom): bool
    {
        $normalise = $this->normaliserNom($nom);

        return $normalise !== '' && in_array($normalise, self::POSTES_HORS_FNL, true);
    }

    private function normaliserNom(string $valeur): string
    {
        $normalise = mb_strtoupper(Str::ascii(trim($valeur)), 'UTF-8');
        $normalise = preg_replace('/[^A-Z0-9]+/', ' ', $normalise) ?? '';

        return trim(preg_replace('/\s+/', ' ', $normalise) ?? '');
    }

    /**
     * @param  array<int, int>  $posteIds
     * @param  array<int, array{mois:int, annee:int, libelle:string}>  $periodes
     * @return Collection<int, PaiementFnl>
     */
    private function paiementsDeLaPeriode(array $posteIds, array $periodes): Collection
    {
        if ($posteIds === [] || $periodes === []) {
            return collect();
        }

        $annees = collect($periodes)->pluck('annee')->unique()->values()->all();
        $cles = collect($periodes)
            ->map(fn ($p) => $p['annee'].'-'.$p['mois'])
            ->all();

        return PaiementFnl::query()
            ->whereIn('poste_id', $posteIds)
            ->whereIn('annee', $annees)
            ->whereIn('statut', ['soumis', 'valide', 'rejete'])
            ->orderByDesc('date_saisie')
            ->get()
            ->filter(fn (PaiementFnl $p) => in_array($p->annee.'-'.$p->mois, $cles, true))
            ->values();
    }

    /**
     * Dernier paiement par poste + mois + année.
     *
     * @param  Collection<int, PaiementFnl>  $paiements
     * @return array<string, PaiementFnl>
     */
    private function indexVersements(Collection $paiements): array
    {
        $index = [];
        foreach ($paiements as $paiement) {
            $cle = $this->cleVersement((int) $paiement->poste_id, (int) $paiement->mois, (int) $paiement->annee);
            if (!isset($index[$cle])) {
                $index[$cle] = $paiement;
            }
        }

        return $index;
    }

    private function cleVersement(int $posteId, int $mois, int $annee): string
    {
        return $posteId.'-'.$annee.'-'.$mois;
    }
}
