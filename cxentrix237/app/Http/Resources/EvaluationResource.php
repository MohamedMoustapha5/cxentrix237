<?php

namespace App\Http\Resources;

use App\Models\Evaluation;
use App\Services\ScoreCalculator;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Résumé d'une évaluation (liste des évaluations, en-tête de la fiche).
 *
 * @mixin Evaluation
 */
class EvaluationResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $statutGlobal = $this->score_global === null ? null : app(ScoreCalculator::class)->statut((float) $this->score_global);

        return [
            'id' => $this->id_evaluation,
            'statut' => [
                'code' => $this->statut->value,
                'libelle' => $this->statut->libelle(),
                'figee' => $this->statut->estFigee(),
            ],
            'score_global' => $this->score_global === null ? null : (float) $this->score_global,
            'statut_global' => $statutGlobal === null ? null : ['code' => $statutGlobal->value, 'libelle' => $statutGlobal->libelle()],
            'date_ouverture' => $this->date_ouverture?->toDateString(),
            'date_cloture' => $this->date_cloture?->toDateString(),
            'site' => $this->whenLoaded('site', fn () => [
                'id' => $this->site->id_site,
                'nom_site' => $this->site->nom_site,
                'ville' => $this->site->ville,
                'client' => $this->site->relationLoaded('client') ? [
                    'id' => $this->site->client->id_client,
                    'raison_sociale' => $this->site->client->raison_sociale,
                ] : null,
            ]),
            'periode' => new PeriodeResource($this->whenLoaded('periode')),
            'auteur' => $this->whenLoaded('auteur', fn () => [
                'id' => $this->auteur->id_utilisateur,
                'nom_complet' => $this->auteur->nomComplet(),
            ]),
        ];
    }
}
