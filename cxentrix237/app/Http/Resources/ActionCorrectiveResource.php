<?php

namespace App\Http\Resources;

use App\Enums\StatutAction;
use App\Models\ActionCorrective;
use App\Models\HistoriqueAction;
use App\Services\PlanActionService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Action du plan d'action, avec les transitions que l'utilisateur connecté peut déclencher
 * et, sur la fiche, l'historique des changements.
 *
 * @mixin ActionCorrective
 */
class ActionCorrectiveResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $planAction = app(PlanActionService::class);

        return [
            'id' => $this->id_action,
            'description' => $this->description,
            'priorite' => ['code' => $this->priorite->value, 'libelle' => $this->priorite->libelle()],
            'echeance' => $this->echeance->toDateString(),
            'en_retard' => $this->statut === StatutAction::EnRetard
                || (in_array($this->statut, [StatutAction::AFaire, StatutAction::EnCours], true) && $this->echeance->lt(today())),
            'statut' => ['code' => $this->statut->value, 'libelle' => $this->statut->libelle()],
            'date_cloture' => $this->date_cloture?->toDateString(),
            'motif' => $this->motif,
            'id_evaluation' => $this->id_evaluation,
            'evaluation' => $this->whenLoaded('evaluation', fn () => [
                'id' => $this->evaluation->id_evaluation,
                'periode' => $this->evaluation->relationLoaded('periode') ? $this->evaluation->periode->libelle() : null,
                'site' => $this->evaluation->relationLoaded('site') ? ['id' => $this->evaluation->site->id_site, 'nom_site' => $this->evaluation->site->nom_site] : null,
            ]),
            'indicateur' => $this->whenLoaded('indicateur', fn () => $this->indicateur === null ? null : [
                'id' => $this->indicateur->id_indicateur,
                'code' => $this->indicateur->code,
                'libelle' => $this->indicateur->libelle,
            ]),
            'responsable' => $this->whenLoaded('responsable', fn () => [
                'id' => $this->responsable->id_utilisateur,
                'nom_complet' => $this->responsable->nomComplet(),
            ]),
            'createur' => $this->whenLoaded('createur', fn () => $this->createur?->nomComplet()),
            'transitions' => $request->user() === null ? [] : collect($planAction->transitionsPossibles($this->resource, $request->user()))
                ->map(fn (string $code): array => [
                    'code' => $code,
                    'libelle' => PlanActionService::TRANSITIONS[$code]['libelle'],
                    'commentaire' => PlanActionService::TRANSITIONS[$code]['commentaire'] ?? null,
                    'commentaire_obligatoire' => isset(PlanActionService::TRANSITIONS[$code]['commentaire']) && empty(PlanActionService::TRANSITIONS[$code]['echeance']),
                    'echeance' => ! empty(PlanActionService::TRANSITIONS[$code]['echeance']),
                ])->values()->all(),
            'modifiable' => $request->user()?->can('update', $this->resource) && ! in_array($this->statut, PlanActionService::STATUTS_FINAUX, true),
            'historique' => $this->whenLoaded('historique', fn () => $this->historique->map(fn (HistoriqueAction $ligne): array => [
                'id' => $ligne->id_historique,
                'date' => $ligne->date_modif->toIso8601String(),
                'ancien_statut' => $ligne->ancien_statut === null ? null : StatutAction::from($ligne->ancien_statut)->libelle(),
                'nouveau_statut' => StatutAction::from($ligne->nouveau_statut)->libelle(),
                'commentaire' => $ligne->commentaire,
                'auteur' => $ligne->utilisateur?->nomComplet() ?? 'Système (automatique)',
            ])->all()),
        ];
    }
}
