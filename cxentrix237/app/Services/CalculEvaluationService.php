<?php

namespace App\Services;

use App\Enums\Statut;
use App\Enums\StatutAction;
use App\Enums\StatutEvaluation;
use App\Exceptions\RegleMetierException;
use App\Models\ActionCorrective;
use App\Models\Evaluation;
use App\Models\Indicateur;
use App\Models\Mesure;
use App\Models\Module;
use App\Models\Periode;
use App\Models\ScoreDimension;
use App\Models\Site;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Moteur de calcul d'une évaluation (dossier de modélisation, figure 12) :
 * scores et statuts des indicateurs, des dimensions et score global, enregistrés en base.
 *
 * Sources des valeurs :
 * - indicateurs saisis par le consultant (table mesure) ;
 * - CSAT, NPS et CES : réponses QR du site sur le mois (F11), à défaut la valeur saisie ;
 * - dimension D5 : actions correctives arrivées à échéance dans le mois. Son score est le taux
 *   brut (CDC §7.3) ; sans action échue, la dimension est exclue et son poids redistribué.
 *
 * Une évaluation clôturée ou archivée est figée : elle n'est jamais recalculée.
 */
class CalculEvaluationService
{
    public const DIMENSION_PLAN_ACTION = 'D5';

    public function __construct(
        private ScoreCalculator $calculateur,
        private SatisfactionService $satisfaction,
    ) {}

    /**
     * @return array{
     *     score_global: ?float,
     *     statut_global: ?Statut,
     *     dimensions: array<string, array{libelle: string, poids: float, score: ?float, statut: ?Statut}>,
     *     indicateurs: array<string, array{libelle: string, dimension: string, valeur: ?float, note: ?int, score: ?float, statut: ?Statut}>,
     *     satisfaction: array<string, array{valeur: ?float, reponses: int, echantillon_suffisant: bool}>,
     *     actions: array{echues: int, dans_les_delais: int},
     * }
     *
     * @throws RegleMetierException
     */
    public function calculer(Evaluation $evaluation): array
    {
        if ($evaluation->statut->estFigee()) {
            throw new RegleMetierException("L'évaluation est {$evaluation->statut->libelle()} : ses scores sont figés et ne sont plus recalculés.");
        }

        $evaluation->loadMissing(['site.client.modules', 'periode', 'mesures']);
        $module = $this->moduleEvalue($evaluation);
        $indicateurs = $module->indicateurs()->actifs()->with('dimension')->orderBy('ordre')->get();
        $ponderations = $module->ponderations()->with('dimension')->get();

        $satisfaction = $this->satisfaction->resume($evaluation->site, $evaluation->periode);
        $actions = $this->compterActionsEchues($evaluation->site, $evaluation->periode);
        $tauxD5 = $this->calculateur->tauxActionsDansLesDelais($actions['echues'], $actions['dans_les_delais']);

        $mesures = $evaluation->mesures->keyBy('id_indicateur');
        $lignes = $indicateurs->map(fn (Indicateur $indicateur): array => $this->calculerIndicateur(
            $indicateur,
            $mesures->get($indicateur->id_indicateur),
            $satisfaction,
            $tauxD5,
        ));

        $dimensions = $ponderations->mapWithKeys(function ($ponderation) use ($lignes): array {
            $score = $this->calculateur->moyennePonderee(
                $lignes->where('id_dimension', $ponderation->id_dimension)
                    ->map(fn (array $ligne): array => ['score' => $ligne['score'], 'poids' => $ligne['poids']])
                    ->values()->all()
            );

            return [$ponderation->dimension->code_dimension => [
                'id_dimension' => $ponderation->id_dimension,
                'libelle' => $ponderation->dimension->libelle,
                'poids' => (float) $ponderation->poids,
                'score' => $score,
                'statut' => $score === null ? null : $this->calculateur->statut($score),
            ]];
        })->sortKeys();

        $scoreGlobal = $this->calculateur->moyennePonderee(
            $dimensions->map(fn (array $dimension): array => ['score' => $dimension['score'], 'poids' => $dimension['poids']])->values()->all()
        );

        $this->enregistrer($evaluation, $lignes, $dimensions, $scoreGlobal);

        return [
            'score_global' => $scoreGlobal,
            'statut_global' => $scoreGlobal === null ? null : $this->calculateur->statut($scoreGlobal),
            'dimensions' => $dimensions->map(fn (array $dimension): array => collect($dimension)->except('id_dimension')->all())->all(),
            'indicateurs' => $lignes->mapWithKeys(fn (array $ligne): array => [$ligne['code'] => collect($ligne)->only(['libelle', 'dimension', 'valeur', 'note', 'score', 'statut'])->all()])->all(),
            'satisfaction' => $satisfaction,
            'actions' => $actions,
        ];
    }

    /**
     * Évaluation (tous statuts) d'un site pour le mois d'une date.
     */
    public function evaluationDuMois(Site $site, CarbonInterface $date): ?Evaluation
    {
        return Evaluation::query()
            ->whereBelongsTo($site)
            ->whereHas('periode', fn ($requete) => $requete->where('mois', $date->month)->where('annee', $date->year))
            ->first();
    }

    /**
     * Recalcule l'évaluation du mois si elle est ouverte : nouvelles réponses QR (D2) ou actions
     * correctives (D5). Une évaluation en revue l'est à sa clôture ; une évaluation clôturée reste figée.
     */
    public function recalculerSiOuverte(Site $site, CarbonInterface $date): void
    {
        $evaluation = $this->evaluationDuMois($site, $date);

        if ($evaluation?->statut !== StatutEvaluation::Ouverte) {
            return;
        }

        try {
            $this->calculer($evaluation);
        } catch (RegleMetierException) {
            // Client sans module unique : la fiche de l'évaluation affiche l'erreur.
        }
    }

    /**
     * Le référentiel appliqué est celui du module actif souscrit par le client du site.
     */
    public function moduleEvalue(Evaluation $evaluation): Module
    {
        $evaluation->loadMissing('site.client.modules');
        $modules = $evaluation->site->client->modules->filter(fn (Module $module): bool => (bool) $module->pivot->actif);

        if ($modules->count() !== 1) {
            throw new RegleMetierException(sprintf(
                'Le client %s doit avoir exactement un module actif pour être évalué (%d trouvé(s)).',
                $evaluation->site->client->raison_sociale,
                $modules->count(),
            ));
        }

        return $modules->first();
    }

    /**
     * @param  array<string, array{valeur: ?float, reponses: int, echantillon_suffisant: bool}>  $satisfaction
     * @return array<string, mixed>
     */
    private function calculerIndicateur(Indicateur $indicateur, ?Mesure $mesure, array $satisfaction, ?float $tauxD5): array
    {
        $estPlanAction = $indicateur->dimension->code_dimension === self::DIMENSION_PLAN_ACTION;
        $valeurSaisie = $mesure?->valeur === null ? null : (float) $mesure->valeur;
        $note = $mesure?->note;
        $nonApplicable = (bool) $mesure?->non_applicable;
        $automatique = false;

        if ($estPlanAction) {
            $valeur = $tauxD5;
            $automatique = true;
            $nonApplicable = false;
            $score = $tauxD5;
        } else {
            $valeur = $valeurSaisie;

            if ($indicateur->cle_satisfaction !== null && $satisfaction[$indicateur->cle_satisfaction->value]['reponses'] > 0) {
                $valeur = $satisfaction[$indicateur->cle_satisfaction->value]['valeur'];
                $automatique = true;
                $nonApplicable = false;
            }

            $score = $this->calculateur->scoreIndicateur($indicateur, $valeur, $note, $nonApplicable);
        }

        return [
            'id_indicateur' => $indicateur->id_indicateur,
            'id_dimension' => $indicateur->id_dimension,
            'code' => $indicateur->code,
            'libelle' => $indicateur->libelle,
            'dimension' => $indicateur->dimension->code_dimension,
            'poids' => (float) $indicateur->poids,
            'valeur' => $valeur,
            'note' => $note,
            'non_applicable' => $nonApplicable,
            'score' => $score,
            'statut' => $score === null ? null : $this->calculateur->statut($score, (float) $indicateur->seuil),
            'automatique' => $automatique,
            'mesure_existante' => $mesure !== null,
        ];
    }

    /**
     * Actions du site (hors annulées) dont l'échéance tombe dans le mois et est déjà passée,
     * et parmi elles celles vérifiées au plus tard à l'échéance.
     *
     * @return array{echues: int, dans_les_delais: int}
     */
    public function compterActionsEchues(Site $site, Periode $periode): array
    {
        $finEcheances = CarbonImmutable::today()->subDay()->min($periode->fin());

        if ($finEcheances->lessThan($periode->debut())) {
            return ['echues' => 0, 'dans_les_delais' => 0];
        }

        $echues = ActionCorrective::query()
            ->whereHas('evaluation', fn ($requete) => $requete->whereBelongsTo($site))
            ->where('statut', '!=', StatutAction::Annulee)
            ->whereDate('echeance', '>=', $periode->debut()->toDateString())
            ->whereDate('echeance', '<=', $finEcheances->toDateString());

        return [
            'echues' => (clone $echues)->count(),
            'dans_les_delais' => $echues->where('statut', StatutAction::Verifiee)->whereColumn('date_cloture', '<=', 'echeance')->count(),
        ];
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $lignes
     * @param  Collection<string, array<string, mixed>>  $dimensions
     */
    private function enregistrer(Evaluation $evaluation, Collection $lignes, Collection $dimensions, ?float $scoreGlobal): void
    {
        DB::transaction(function () use ($evaluation, $lignes, $dimensions, $scoreGlobal): void {
            foreach ($lignes as $ligne) {
                if ($ligne['automatique']) {
                    Mesure::upsert([[
                        'id_evaluation' => $evaluation->id_evaluation,
                        'id_indicateur' => $ligne['id_indicateur'],
                        'valeur' => $ligne['valeur'],
                        'non_applicable' => false,
                        'score' => $ligne['score'],
                        'statut' => $ligne['statut']?->value,
                        'date_saisie' => now(),
                    ]], ['id_evaluation', 'id_indicateur'], ['valeur', 'non_applicable', 'score', 'statut', 'date_saisie']);
                } elseif ($ligne['mesure_existante']) {
                    Mesure::where('id_evaluation', $evaluation->id_evaluation)
                        ->where('id_indicateur', $ligne['id_indicateur'])
                        ->update(['score' => $ligne['score'], 'statut' => $ligne['statut']?->value]);
                }
            }

            ScoreDimension::where('id_evaluation', $evaluation->id_evaluation)->delete();
            ScoreDimension::insert($dimensions
                ->filter(fn (array $dimension): bool => $dimension['score'] !== null)
                ->map(fn (array $dimension): array => [
                    'id_evaluation' => $evaluation->id_evaluation,
                    'id_dimension' => $dimension['id_dimension'],
                    'score' => $dimension['score'],
                    'statut' => $dimension['statut']->value,
                ])->values()->all());

            $evaluation->forceFill(['score_global' => $scoreGlobal])->save();
        });

        $evaluation->unsetRelation('mesures');
    }
}
