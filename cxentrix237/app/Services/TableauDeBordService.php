<?php

namespace App\Services;

use App\Enums\Statut;
use App\Enums\StatutAction;
use App\Models\ActionCorrective;
use App\Models\Dimension;
use App\Models\Evaluation;
use App\Models\Indicateur;
use App\Models\Mesure;
use App\Models\Periode;
use App\Models\Ponderation;
use App\Models\ReponseClient;
use App\Models\Site;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Données des tableaux de bord (CDC §8.2, écrans 1 à 4 ; maquettes 02 à 05).
 *
 * Tout est lu dans les scores enregistrés par le moteur de calcul : les évaluations clôturées
 * sont figées, les autres (ouvertes, en revue) sont signalées « provisoires ». Les brouillons
 * ne sont jamais affichés.
 */
class TableauDeBordService
{
    private const MOIS_AFFICHES = 6;

    private const TRIMESTRES_AFFICHES = 4;

    public function __construct(
        private SatisfactionService $satisfaction,
        private ScoreCalculator $calculateur,
    ) {}

    /**
     * Écran 1 — accueil : score global, dimensions, points d'attention, satisfaction, plan d'action.
     *
     * @return array<string, mixed>
     */
    public function accueil(Site $site, ?int $idPeriode): array
    {
        $evaluations = $this->evaluations($site);
        $evaluation = $this->selection($evaluations, $idPeriode);
        $entete = $this->entete($site, $evaluations, $evaluation);

        if ($evaluation === null) {
            return $entete;
        }

        $precedente = $this->precedente($evaluations, $evaluation);
        $mesures = $this->mesures($evaluation);
        $detailSatisfaction = $this->satisfaction->detail($site, $evaluation->periode);

        return [
            ...$entete,
            'score_global' => $this->nombre($evaluation->score_global),
            'statut_global' => $this->statutDuScore($evaluation->score_global),
            'ecart' => $this->ecart($evaluation->score_global, $precedente?->score_global),
            'dimensions' => $this->dimensions($evaluation, $precedente),
            'evolution' => $this->historique($evaluations, $evaluation)
                ->map(fn (Evaluation $e): array => [...$this->moisCourt($e), 'score' => $this->nombre($e->score_global)])
                ->values()->all(),
            'compteurs' => [
                'avis_mois' => ReponseClient::retenues()
                    ->whereIn('id_point', $site->pointsContact()->select('id_point'))
                    ->whereBetween('date_reponse', [$evaluation->periode->debut(), $evaluation->periode->fin()])
                    ->count(),
                'indicateurs_suivis' => $mesures->count(),
                'non_conformites' => $mesures->where('statut', Statut::NonConforme)->count(),
                'actions_en_retard' => $this->actionsDuSite($site)->enRetard()->count(),
            ],
            'points_attention' => $mesures
                ->filter(fn (Mesure $mesure): bool => in_array($mesure->statut, [Statut::NonConforme, Statut::ASurveiller], true))
                ->sortBy(fn (Mesure $mesure): float => (float) $mesure->score)
                ->take(5)
                ->map(fn (Mesure $mesure): array => $this->ligne($mesure))
                ->values()->all(),
            'satisfaction' => [
                'resume' => $detailSatisfaction['resume'],
                'objectifs' => $this->objectifsSatisfaction($mesures),
                'derniers_commentaires' => array_slice($detailSatisfaction['commentaires'], 0, 3),
            ],
            'plan_action' => $this->planAction($site),
        ];
    }

    /**
     * Écran 2 — détail d'une dimension : indicateurs (valeur, objectif, seuil, écart), évolution, observations.
     *
     * @return array<string, mixed>
     */
    public function dimension(Site $site, string $code, ?int $idPeriode): array
    {
        $dimension = Dimension::where('code_dimension', strtoupper($code))->first()
            ?? throw new NotFoundHttpException("La dimension {$code} n'existe pas.");

        $evaluations = $this->evaluations($site);
        $evaluation = $this->selection($evaluations, $idPeriode);
        $entete = [...$this->entete($site, $evaluations, $evaluation), 'dimension' => ['code' => $dimension->code_dimension, 'libelle' => $dimension->libelle]];

        if ($evaluation === null) {
            return $entete;
        }

        $precedente = $this->precedente($evaluations, $evaluation);
        $dimensions = collect($this->dimensions($evaluation, $precedente));
        $courante = $dimensions->firstWhere('code', $dimension->code_dimension);
        $mesuresPrecedentes = $precedente ? $this->mesures($precedente)->keyBy('id_indicateur') : collect();
        $lignes = $this->mesures($evaluation)
            ->filter(fn (Mesure $mesure): bool => $mesure->indicateur->id_dimension === $dimension->id_dimension)
            ->map(fn (Mesure $mesure): array => $this->ligne($mesure, $mesuresPrecedentes->get($mesure->id_indicateur)))
            ->values();

        return [
            ...$entete,
            'onglets' => $dimensions->map(fn (array $d): array => collect($d)->only(['code', 'libelle', 'score', 'statut'])->all())->all(),
            'score' => $courante['score'] ?? null,
            'statut' => $courante['statut'] ?? null,
            'ecart' => $courante['ecart'] ?? null,
            'poids' => $courante['poids'] ?? null,
            'contribution' => isset($courante['score'], $courante['poids']) ? round($courante['score'] * $courante['poids'] / 100, 2) : null,
            'compteurs' => [
                'indicateurs' => $lignes->count(),
                'conformes_ou_plus' => $lignes->filter(fn (array $l): bool => in_array($l['statut']['code'] ?? null, ['EXCELLENCE', 'CONFORME'], true))->count(),
                'non_conformes' => $lignes->filter(fn (array $l): bool => ($l['statut']['code'] ?? null) === 'NON_CONFORME')->count(),
            ],
            'indicateurs' => $lignes->all(),
            'evolution' => $this->historique($evaluations, $evaluation)
                ->map(fn (Evaluation $e): array => [
                    ...$this->moisCourt($e),
                    'score' => $this->nombre($e->scoresDimension->firstWhere('id_dimension', $dimension->id_dimension)?->score),
                ])->values()->all(),
            'observations' => $evaluation->observations()
                ->whereHas('indicateur', fn ($requete) => $requete->where('id_dimension', $dimension->id_dimension))
                ->with('indicateur')
                ->orderBy('date_creation')
                ->get()
                ->map(fn ($observation): array => [
                    'id' => $observation->id_observation,
                    'type' => ['code' => $observation->type_obs->value, 'libelle' => $observation->type_obs->libelle()],
                    'texte' => $observation->texte,
                    'indicateur' => $observation->indicateur->code,
                ])->all(),
        ];
    }

    /**
     * Écran 3 — satisfaction client du mois de l'évaluation choisie (à défaut, du mois en cours).
     *
     * @return array<string, mixed>
     */
    public function satisfaction(Site $site, ?int $idPeriode): array
    {
        $evaluations = $this->evaluations($site);
        $evaluation = $this->selection($evaluations, $idPeriode);
        $periode = $evaluation?->periode
            ?? Periode::where(['mois' => now()->month, 'annee' => now()->year])->first();

        $entete = $this->entete($site, $evaluations, $evaluation);

        if ($periode === null) {
            return $entete;
        }

        return [
            ...$entete,
            'periode' => $this->periode($periode),
            ...$this->satisfaction->detail($site, $periode),
            'objectifs' => $evaluation ? $this->objectifsSatisfaction($this->mesures($evaluation)) : [],
            'evolution' => $this->satisfaction->evolution($site, $periode, self::MOIS_AFFICHES),
        ];
    }

    /**
     * Écran 4 — comparaisons mois par mois, trimestre par trimestre et entre sites du client.
     *
     * Un trimestre vaut la moyenne simple des mois évalués qu'il contient.
     *
     * @return array<string, mixed>
     */
    public function comparaisons(Site $site, ?int $idPeriode): array
    {
        $evaluations = $this->evaluations($site);
        $evaluation = $this->selection($evaluations, $idPeriode);
        $entete = $this->entete($site, $evaluations, $evaluation);

        if ($evaluation === null) {
            return $entete;
        }

        $dimensions = Dimension::orderBy('code_dimension')->get();
        $historique = $this->historique($evaluations, $evaluation);

        return [
            ...$entete,
            'mois' => $this->comparaisonMensuelle($historique, $dimensions),
            'trimestres' => $this->comparaisonTrimestrielle($evaluations->filter(fn (Evaluation $e): bool => $this->rang($e) <= $this->rang($evaluation)), $dimensions),
            'sites' => $this->comparaisonSites($site, $evaluation->periode, $dimensions),
            'lecture' => $this->lecture($historique, $dimensions),
        ];
    }

    /**
     * @return EloquentCollection<int, Evaluation> évaluations publiées du site, de la plus ancienne à la plus récente
     */
    private function evaluations(Site $site): EloquentCollection
    {
        return Evaluation::publiees()
            ->whereBelongsTo($site)
            ->with(['periode', 'scoresDimension'])
            ->get()
            ->sortBy(fn (Evaluation $evaluation): int => $this->rang($evaluation))
            ->values();
    }

    /**
     * @param  EloquentCollection<int, Evaluation>  $evaluations
     */
    private function selection(EloquentCollection $evaluations, ?int $idPeriode): ?Evaluation
    {
        return $idPeriode === null
            ? $evaluations->last()
            : $evaluations->firstWhere('id_periode', $idPeriode);
    }

    /**
     * @param  EloquentCollection<int, Evaluation>  $evaluations
     */
    private function precedente(EloquentCollection $evaluations, Evaluation $evaluation): ?Evaluation
    {
        return $evaluations->filter(fn (Evaluation $e): bool => $this->rang($e) < $this->rang($evaluation))->last();
    }

    /**
     * @param  EloquentCollection<int, Evaluation>  $evaluations
     * @return Collection<int, Evaluation> les derniers mois évalués jusqu'à l'évaluation choisie incluse
     */
    private function historique(EloquentCollection $evaluations, Evaluation $evaluation): Collection
    {
        return $evaluations->filter(fn (Evaluation $e): bool => $this->rang($e) <= $this->rang($evaluation))
            ->take(-self::MOIS_AFFICHES)
            ->values()
            ->toBase();
    }

    /**
     * @param  EloquentCollection<int, Evaluation>  $evaluations
     * @return array<string, mixed>
     */
    private function entete(Site $site, EloquentCollection $evaluations, ?Evaluation $evaluation): array
    {
        $site->loadMissing('client');

        return [
            'site' => ['id' => $site->id_site, 'nom_site' => $site->nom_site, 'ville' => $site->ville],
            'client' => ['id' => $site->client->id_client, 'raison_sociale' => $site->client->raison_sociale, 'logo_url' => $site->client->urlLogo()],
            'periodes' => $evaluations->reverse()->map(fn (Evaluation $e): array => [
                ...$this->periode($e->periode),
                'provisoire' => ! $e->statut->estFigee(),
            ])->values()->all(),
            'periode' => $evaluation ? $this->periode($evaluation->periode) : null,
            'evaluation' => $evaluation ? [
                'id' => $evaluation->id_evaluation,
                'statut' => ['code' => $evaluation->statut->value, 'libelle' => $evaluation->statut->libelle()],
                'provisoire' => ! $evaluation->statut->estFigee(),
            ] : null,
            'precedente' => ($precedente = $evaluation ? $this->precedente($evaluations, $evaluation) : null) ? [
                ...$this->periode($precedente->periode),
                'score_global' => $this->nombre($precedente->score_global),
            ] : null,
        ];
    }

    /**
     * Les 5 dimensions avec poids, score, statut et écart vs l'évaluation précédente.
     *
     * @return list<array<string, mixed>>
     */
    private function dimensions(Evaluation $evaluation, ?Evaluation $precedente): array
    {
        $poids = $this->poidsDesDimensions($evaluation);

        return Dimension::orderBy('code_dimension')->get()->map(function (Dimension $dimension) use ($evaluation, $precedente, $poids): array {
            $score = $evaluation->scoresDimension->firstWhere('id_dimension', $dimension->id_dimension);
            $avant = $precedente?->scoresDimension->firstWhere('id_dimension', $dimension->id_dimension);

            return [
                'code' => $dimension->code_dimension,
                'libelle' => $dimension->libelle,
                'poids' => $poids[$dimension->id_dimension] ?? (float) $dimension->poids_defaut,
                'score' => $this->nombre($score?->score),
                'statut' => $this->statut($score?->statut),
                'ecart' => $this->ecart($score?->score, $avant?->score),
            ];
        })->all();
    }

    /**
     * Pondérations du module évalué (repéré par les indicateurs mesurés).
     *
     * @return array<int, float>
     */
    private function poidsDesDimensions(Evaluation $evaluation): array
    {
        $idModule = Indicateur::whereIn('id_indicateur', $evaluation->mesures()->select('id_indicateur'))->value('id_module');

        return $idModule === null ? [] : Ponderation::where('id_module', $idModule)->pluck('poids', 'id_dimension')->map(fn ($poids): float => (float) $poids)->all();
    }

    /**
     * @return EloquentCollection<int, Mesure>
     */
    private function mesures(Evaluation $evaluation): EloquentCollection
    {
        return Mesure::where('id_evaluation', $evaluation->id_evaluation)
            ->with('indicateur.dimension')
            ->get()
            ->sortBy(fn (Mesure $mesure): int => $mesure->indicateur->ordre)
            ->values();
    }

    /**
     * @return array<string, mixed>
     */
    private function ligne(Mesure $mesure, ?Mesure $precedente = null): array
    {
        $indicateur = $mesure->indicateur;

        return [
            'id' => $indicateur->id_indicateur,
            'code' => $indicateur->code,
            'libelle' => $indicateur->libelle,
            'dimension' => $indicateur->dimension->code_dimension,
            'type' => $indicateur->type->value,
            'sens' => $indicateur->sens->value,
            'unite' => $indicateur->unite,
            'cle_satisfaction' => $indicateur->cle_satisfaction?->value,
            'objectif' => $this->nombre($indicateur->objectif),
            'seuil' => (float) $indicateur->seuil,
            'valeur' => $this->nombre($mesure->valeur),
            'note' => $mesure->note,
            'non_applicable' => $mesure->non_applicable,
            'score' => $this->nombre($mesure->score),
            'statut' => $this->statut($mesure->statut),
            'ecart' => $this->ecart($mesure->score, $precedente?->score),
        ];
    }

    /**
     * Objectifs de CSAT, NPS et CES fixés dans le référentiel.
     *
     * @param  EloquentCollection<int, Mesure>  $mesures
     * @return array<string, ?float>
     */
    private function objectifsSatisfaction(EloquentCollection $mesures): array
    {
        return $mesures->filter(fn (Mesure $mesure): bool => $mesure->indicateur->cle_satisfaction !== null)
            ->mapWithKeys(fn (Mesure $mesure): array => [$mesure->indicateur->cle_satisfaction->value => $this->nombre($mesure->indicateur->objectif)])
            ->all();
    }

    /**
     * @return Builder<ActionCorrective>
     */
    private function actionsDuSite(Site $site): Builder
    {
        return ActionCorrective::whereHas('evaluation', fn ($requete) => $requete->whereBelongsTo($site));
    }

    /**
     * @return array<string, mixed>
     */
    private function planAction(Site $site): array
    {
        $parStatut = $this->actionsDuSite($site)->where('statut', '!=', StatutAction::Annulee)
            ->toBase()->selectRaw('statut, count(*) as total')->groupBy('statut')->pluck('total', 'statut');
        $premiereEnRetard = $this->actionsDuSite($site)->enRetard()->orderBy('echeance')->first();

        return [
            'total' => (int) $parStatut->sum(),
            'par_statut' => collect([StatutAction::Verifiee, StatutAction::Realisee, StatutAction::EnCours, StatutAction::AFaire, StatutAction::EnRetard])
                ->map(fn (StatutAction $statut): array => ['code' => $statut->value, 'libelle' => $statut->libelle(), 'total' => (int) ($parStatut[$statut->value] ?? 0)])
                ->all(),
            'en_retard' => $this->actionsDuSite($site)->enRetard()->count(),
            'premiere_en_retard' => $premiereEnRetard ? [
                'description' => $premiereEnRetard->description,
                'echeance' => $premiereEnRetard->echeance->toDateString(),
            ] : null,
        ];
    }

    /**
     * @param  Collection<int, Evaluation>  $historique
     * @param  EloquentCollection<int, Dimension>  $dimensions
     * @return array<string, mixed>
     */
    private function comparaisonMensuelle(Collection $historique, EloquentCollection $dimensions): array
    {
        $ligne = function (string $code, string $libelle, Collection $valeurs): array {
            $connues = $valeurs->filter(fn (?float $v): bool => $v !== null)->values();

            return [
                'code' => $code,
                'libelle' => $libelle,
                'valeurs' => $valeurs->values()->all(),
                'ecart' => $valeurs->count() >= 2 ? $this->ecart($valeurs->last(), $valeurs->get($valeurs->count() - 2)) : null,
                'statut' => $connues->isEmpty() || $valeurs->last() === null ? null : $this->statutDuScore($valeurs->last()),
            ];
        };

        return [
            'colonnes' => $historique->map(fn (Evaluation $e): array => [...$this->moisCourt($e), 'provisoire' => ! $e->statut->estFigee()])->all(),
            'lignes' => [
                ...$dimensions->map(fn (Dimension $dimension): array => $ligne(
                    $dimension->code_dimension,
                    $dimension->libelle,
                    $historique->map(fn (Evaluation $e): ?float => $this->nombre($e->scoresDimension->firstWhere('id_dimension', $dimension->id_dimension)?->score))->values(),
                ))->all(),
                $ligne('GLOBAL', 'Score global', $historique->map(fn (Evaluation $e): ?float => $this->nombre($e->score_global))->values()),
            ],
        ];
    }

    /**
     * @param  Collection<int, Evaluation>  $evaluations
     * @param  EloquentCollection<int, Dimension>  $dimensions
     * @return list<array<string, mixed>>
     */
    private function comparaisonTrimestrielle(Collection $evaluations, EloquentCollection $dimensions): array
    {
        $trimestres = $evaluations->groupBy(fn (Evaluation $e): string => $e->periode->annee.'-T'.$e->periode->trimestre)->take(-self::TRIMESTRES_AFFICHES);
        $precedent = null;

        return $trimestres->map(function (Collection $mois, string $cle) use ($dimensions, &$precedent): array {
            [$annee, $trimestre] = explode('-', $cle);
            $global = $this->moyenne($mois->map(fn (Evaluation $e): ?float => $this->nombre($e->score_global)));
            $resultat = [
                'libelle' => "{$trimestre} {$annee}",
                'mois_evalues' => $mois->map(fn (Evaluation $e): string => $this->moisCourt($e)['libelle'])->values()->all(),
                'score_global' => $global,
                'statut' => $global === null ? null : $this->statutDuScore($global),
                'ecart' => $this->ecart($global, $precedent),
                'dimensions' => $dimensions->mapWithKeys(fn (Dimension $dimension): array => [
                    $dimension->code_dimension => $this->moyenne($mois->map(fn (Evaluation $e): ?float => $this->nombre($e->scoresDimension->firstWhere('id_dimension', $dimension->id_dimension)?->score))),
                ])->all(),
            ];
            $precedent = $global;

            return $resultat;
        })->values()->all();
    }

    /**
     * @param  EloquentCollection<int, Dimension>  $dimensions
     * @return list<array<string, mixed>>
     */
    private function comparaisonSites(Site $site, Periode $periode, EloquentCollection $dimensions): array
    {
        $sites = Site::where('id_client', $site->id_client)->orderBy('nom_site')->get();
        $evaluations = Evaluation::publiees()
            ->whereIn('id_site', $sites->pluck('id_site'))
            ->whereBelongsTo($periode)
            ->with('scoresDimension')
            ->get()
            ->keyBy('id_site');

        return $sites->map(function (Site $autre) use ($evaluations, $dimensions): array {
            $evaluation = $evaluations->get($autre->id_site);

            return [
                'id' => $autre->id_site,
                'nom_site' => $autre->nom_site,
                'score_global' => $this->nombre($evaluation?->score_global),
                'statut' => $evaluation?->score_global === null ? null : $this->statutDuScore($evaluation->score_global),
                'provisoire' => $evaluation ? ! $evaluation->statut->estFigee() : null,
                'dimensions' => $dimensions->mapWithKeys(fn (Dimension $dimension): array => [
                    $dimension->code_dimension => $this->nombre($evaluation?->scoresDimension->firstWhere('id_dimension', $dimension->id_dimension)?->score),
                ])->all(),
            ];
        })->all();
    }

    /**
     * Lecture automatique des résultats (maquette 05), en phrases simples.
     *
     * @param  Collection<int, Evaluation>  $historique
     * @param  EloquentCollection<int, Dimension>  $dimensions
     * @return list<string>
     */
    private function lecture(Collection $historique, EloquentCollection $dimensions): array
    {
        $phrases = [];
        $derniere = $historique->last();
        $premiere = $historique->first();
        $avant = $historique->count() >= 2 ? $historique->get($historique->count() - 2) : null;

        if ($avant !== null && $premiere->score_global !== null && $derniere->score_global !== null) {
            $phrases[] = sprintf(
                'Score global : %s en %s contre %s en %s (%s pt).',
                $this->texte($derniere->score_global),
                $this->moisCourt($derniere)['libelle'],
                $this->texte($premiere->score_global),
                $this->moisCourt($premiere)['libelle'],
                $this->texteEcart((float) $derniere->score_global - (float) $premiere->score_global),
            );
        }

        if ($avant !== null) {
            $variations = $dimensions->map(fn (Dimension $dimension): array => [
                'dimension' => $dimension,
                'avant' => $avant->scoresDimension->firstWhere('id_dimension', $dimension->id_dimension)?->score,
                'apres' => $derniere->scoresDimension->firstWhere('id_dimension', $dimension->id_dimension)?->score,
            ])->filter(fn (array $v): bool => $v['avant'] !== null && $v['apres'] !== null)
                ->map(fn (array $v): array => [...$v, 'ecart' => (float) $v['apres'] - (float) $v['avant']]);

            $meilleure = $variations->sortByDesc('ecart')->first();
            if ($meilleure && $meilleure['ecart'] > 0) {
                $phrases[] = "Plus forte progression : {$meilleure['dimension']->code_dimension} — {$meilleure['dimension']->libelle} ({$this->texteEcart($meilleure['ecart'])} pt).";
            }

            $pire = $variations->sortBy('ecart')->first();
            if ($pire && $pire['ecart'] < 0) {
                $phrases[] = "Recul à surveiller : {$pire['dimension']->code_dimension} — {$pire['dimension']->libelle} ({$this->texteEcart($pire['ecart'])} pt).";
            }

            foreach ($variations as $variation) {
                $statutAvant = $this->calculateur->statut((float) $variation['avant']);
                $statutApres = $this->calculateur->statut((float) $variation['apres']);
                if ($statutAvant !== $statutApres) {
                    $phrases[] = "{$variation['dimension']->code_dimension} passe de « {$statutAvant->libelle()} » à « {$statutApres->libelle()} ».";
                }
            }
        }

        $priorite = Mesure::where('id_evaluation', $derniere->id_evaluation)->whereNotNull('score')->with('indicateur.dimension')->orderBy('score')->first();
        if ($priorite !== null && $priorite->statut === Statut::NonConforme) {
            $phrases[] = "Priorité : {$priorite->indicateur->libelle} ({$priorite->indicateur->dimension->code_dimension}, score {$this->texte($priorite->score)}).";
        }

        return $phrases;
    }

    /**
     * @param  Collection<int, ?float>  $valeurs
     */
    private function moyenne(Collection $valeurs): ?float
    {
        $connues = $valeurs->filter(fn (?float $valeur): bool => $valeur !== null);

        return $connues->isEmpty() ? null : round($connues->avg(), 2);
    }

    private function rang(Evaluation $evaluation): int
    {
        return $evaluation->periode->annee * 100 + $evaluation->periode->mois;
    }

    /**
     * @return array{id: int, libelle: string, mois: int, annee: int}
     */
    private function periode(Periode $periode): array
    {
        return ['id' => $periode->id_periode, 'libelle' => $periode->libelle(), 'mois' => $periode->mois, 'annee' => $periode->annee];
    }

    /**
     * @return array{libelle: string, id_periode: int}
     */
    private function moisCourt(Evaluation $evaluation): array
    {
        return [
            'id_periode' => $evaluation->id_periode,
            'libelle' => ucfirst($evaluation->periode->debut()->locale('fr')->translatedFormat('M Y')),
        ];
    }

    private function statutDuScore(mixed $score): ?array
    {
        return $score === null ? null : $this->statut($this->calculateur->statut((float) $score));
    }

    /**
     * @return array{code: string, libelle: string}|null
     */
    private function statut(?Statut $statut): ?array
    {
        return $statut === null ? null : ['code' => $statut->value, 'libelle' => $statut->libelle()];
    }

    private function ecart(mixed $score, mixed $reference): ?float
    {
        return $score === null || $reference === null ? null : round((float) $score - (float) $reference, 2);
    }

    private function nombre(mixed $valeur): ?float
    {
        return $valeur === null ? null : (float) $valeur;
    }

    private function texte(mixed $valeur): string
    {
        return number_format((float) $valeur, 1, ',', ' ');
    }

    private function texteEcart(float $ecart): string
    {
        return ($ecart >= 0 ? '+' : '−').number_format(abs($ecart), 1, ',', ' ');
    }
}
