<?php

namespace App\Services;

use App\Enums\Role;
use App\Enums\Statut;
use App\Enums\StatutEvaluation;
use App\Exceptions\RegleMetierException;
use App\Http\Resources\ActionCorrectiveResource;
use App\Http\Resources\EvaluationResource;
use App\Http\Resources\ObservationResource;
use App\Models\Evaluation;
use App\Models\Indicateur;
use App\Models\Mesure;
use App\Models\Module;
use App\Models\Utilisateur;

/**
 * Fiche complète d'une évaluation pour l'écran « Évaluation terrain » (maquette 06) :
 * grille des indicateurs par dimension avec les scores enregistrés, avancement de la saisie,
 * points bloquants, observations, actions et transitions possibles.
 *
 * Une évaluation figée affiche les indicateurs effectivement mesurés, même désactivés depuis.
 */
class FicheEvaluationService
{
    private const TRANSITIONS = [
        'BROUILLON' => ['ouvrir', 'supprimer'],
        'OUVERTE' => ['recalculer', 'revue'],
        'EN_REVUE' => ['corrections', 'cloturer'],
        'CLOTUREE' => [],
        'ARCHIVEE' => [],
    ];

    public function __construct(
        private CalculEvaluationService $calcul,
        private CycleEvaluationService $cycle,
        private SatisfactionService $satisfaction,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function fiche(Evaluation $evaluation): array
    {
        $evaluation->load([
            'site.client.modules',
            'periode',
            'auteur',
            'mesures.saisiPar',
            'scoresDimension',
            'observations' => fn ($requete) => $requete->with('indicateur')->orderBy('date_creation'),
            'actionsCorrectives' => fn ($requete) => $requete->with(['indicateur', 'responsable', 'evaluation.site'])->orderBy('echeance'),
        ]);

        $erreurModule = null;
        $module = null;

        try {
            $module = $this->module($evaluation);
        } catch (RegleMetierException $exception) {
            $erreurModule = $exception->getMessage();
        }

        $satisfaction = $this->satisfaction->resume($evaluation->site, $evaluation->periode);
        $dimensions = $module === null ? [] : $this->dimensions($evaluation, $module, $satisfaction);
        $manuels = collect($dimensions)->flatMap(fn (array $dimension): array => $dimension['indicateurs'])->where('saisie', 'MANUELLE');
        $actif = in_array($evaluation->statut, [StatutEvaluation::Ouverte, StatutEvaluation::EnRevue], true);

        return [
            ...(new EvaluationResource($evaluation))->resolve(),
            'module' => $module === null ? null : ['id' => $module->id_module, 'code' => $module->code_module, 'nom' => $module->nom_module],
            'erreur_module' => $erreurModule,
            'modifiable' => $evaluation->statut === StatutEvaluation::Ouverte && $module !== null,
            'transitions' => $module === null ? [] : self::TRANSITIONS[$evaluation->statut->value],
            'dimensions' => $dimensions,
            'avancement' => ['saisis' => $manuels->where('saisi', true)->count(), 'total' => $manuels->count()],
            'satisfaction' => $satisfaction,
            'plan_action' => $this->calcul->compterActionsEchues($evaluation->site, $evaluation->periode),
            'controles' => $actif && $module !== null ? $this->cycle->controles($evaluation) : [],
            'observations' => ObservationResource::collection($evaluation->observations)->resolve(),
            'actions' => ActionCorrectiveResource::collection($evaluation->actionsCorrectives)->resolve(),
            'responsables' => $this->responsables($evaluation),
        ];
    }

    private function module(Evaluation $evaluation): Module
    {
        if ($evaluation->statut->estFigee() && $evaluation->mesures->isNotEmpty()) {
            return Indicateur::findOrFail($evaluation->mesures->first()->id_indicateur)->module;
        }

        return $this->calcul->moduleEvalue($evaluation);
    }

    /**
     * @param  array<string, array{valeur: ?float, reponses: int, echantillon_suffisant: bool}>  $satisfaction
     * @return list<array<string, mixed>>
     */
    private function dimensions(Evaluation $evaluation, Module $module, array $satisfaction): array
    {
        $requete = $evaluation->statut->estFigee()
            ? Indicateur::whereIn('id_indicateur', $evaluation->mesures->pluck('id_indicateur'))
            : $module->indicateurs()->actifs();
        $indicateurs = $requete->with('dimension')->orderBy('ordre')->get();
        $mesures = $evaluation->mesures->keyBy('id_indicateur');
        $scores = $evaluation->scoresDimension->keyBy('id_dimension');

        return $module->ponderations()->with('dimension')->get()
            ->sortBy(fn ($ponderation): string => $ponderation->dimension->code_dimension)
            ->map(function ($ponderation) use ($indicateurs, $mesures, $scores, $satisfaction): array {
                $lignes = $indicateurs->where('id_dimension', $ponderation->id_dimension)
                    ->map(fn (Indicateur $indicateur): array => $this->ligne($indicateur, $mesures->get($indicateur->id_indicateur), $satisfaction))
                    ->values();
                $score = $scores->get($ponderation->id_dimension);
                $manuels = $lignes->where('saisie', 'MANUELLE');

                return [
                    'code' => $ponderation->dimension->code_dimension,
                    'libelle' => $ponderation->dimension->libelle,
                    'poids' => (float) $ponderation->poids,
                    'score' => $score === null ? null : (float) $score->score,
                    'statut' => $this->statut($score?->statut),
                    'saisis' => $manuels->where('saisi', true)->count(),
                    'a_saisir' => $manuels->count(),
                    'indicateurs' => $lignes->all(),
                ];
            })
            ->values()
            ->all();
    }

    /**
     * @param  array<string, array{valeur: ?float, reponses: int, echantillon_suffisant: bool}>  $satisfaction
     * @return array<string, mixed>
     */
    private function ligne(Indicateur $indicateur, ?Mesure $mesure, array $satisfaction): array
    {
        $saisie = match (true) {
            $indicateur->dimension->code_dimension === CalculEvaluationService::DIMENSION_PLAN_ACTION => 'PLAN_ACTION',
            $indicateur->cle_satisfaction !== null && $satisfaction[$indicateur->cle_satisfaction->value]['reponses'] > 0 => 'QR',
            default => 'MANUELLE',
        };

        return [
            'id' => $indicateur->id_indicateur,
            'code' => $indicateur->code,
            'libelle' => $indicateur->libelle,
            'type' => ['code' => $indicateur->type->value, 'libelle' => $indicateur->type->libelle()],
            'sens' => $indicateur->sens->value,
            'unite' => $indicateur->unite,
            'objectif' => $indicateur->objectif === null ? null : (float) $indicateur->objectif,
            'seuil' => (float) $indicateur->seuil,
            'source' => $indicateur->source,
            'cle_satisfaction' => $indicateur->cle_satisfaction?->value,
            'bornes' => $indicateur->bornesSaisie(),
            'saisie' => $saisie,
            'valeur' => $mesure?->valeur === null ? null : (float) $mesure->valeur,
            'note' => $mesure?->note,
            'non_applicable' => (bool) $mesure?->non_applicable,
            'saisi' => $mesure !== null && ($mesure->non_applicable || $mesure->valeur !== null || $mesure->note !== null),
            'score' => $mesure?->score === null ? null : (float) $mesure->score,
            'statut' => $this->statut($mesure?->statut),
            'date_saisie' => $mesure?->date_saisie?->toIso8601String(),
            'saisi_par' => $mesure?->saisiPar?->nomComplet(),
        ];
    }

    /**
     * @return array{code: string, libelle: string}|null
     */
    private function statut(?Statut $statut): ?array
    {
        return $statut === null ? null : ['code' => $statut->value, 'libelle' => $statut->libelle()];
    }

    /**
     * Utilisateurs actifs du client à qui une action corrective peut être affectée.
     *
     * @return list<array{id: int, nom_complet: string, role: string}>
     */
    private function responsables(Evaluation $evaluation): array
    {
        return Utilisateur::query()
            ->where('id_client', $evaluation->site->id_client)
            ->where('actif', true)
            ->whereNotIn('role', [Role::SuperAdmin, Role::Consultant])
            ->orderBy('nom')
            ->get()
            ->map(fn (Utilisateur $utilisateur): array => [
                'id' => $utilisateur->id_utilisateur,
                'nom_complet' => $utilisateur->nomComplet(),
                'role' => $utilisateur->role->libelle(),
            ])
            ->all();
    }
}
