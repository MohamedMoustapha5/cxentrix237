<?php

namespace App\Http\Resources;

use App\Models\ActionCorrective;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin ActionCorrective
 */
class ActionCorrectiveResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id_action,
            'description' => $this->description,
            'priorite' => ['code' => $this->priorite->value, 'libelle' => $this->priorite->libelle()],
            'echeance' => $this->echeance->toDateString(),
            'statut' => ['code' => $this->statut->value, 'libelle' => $this->statut->libelle()],
            'date_cloture' => $this->date_cloture?->toDateString(),
            'id_evaluation' => $this->id_evaluation,
            'indicateur' => $this->whenLoaded('indicateur', fn () => $this->indicateur === null ? null : [
                'id' => $this->indicateur->id_indicateur,
                'code' => $this->indicateur->code,
                'libelle' => $this->indicateur->libelle,
            ]),
            'responsable' => $this->whenLoaded('responsable', fn () => [
                'id' => $this->responsable->id_utilisateur,
                'nom_complet' => $this->responsable->nomComplet(),
            ]),
        ];
    }
}
