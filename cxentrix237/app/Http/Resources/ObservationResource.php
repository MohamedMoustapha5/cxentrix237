<?php

namespace App\Http\Resources;

use App\Models\Observation;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Observation
 */
class ObservationResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id_observation,
            'type' => ['code' => $this->type_obs->value, 'libelle' => $this->type_obs->libelle()],
            'texte' => $this->texte,
            'date_creation' => $this->date_creation?->toIso8601String(),
            'indicateur' => $this->whenLoaded('indicateur', fn () => $this->indicateur === null ? null : [
                'id' => $this->indicateur->id_indicateur,
                'code' => $this->indicateur->code,
                'libelle' => $this->indicateur->libelle,
            ]),
        ];
    }
}
