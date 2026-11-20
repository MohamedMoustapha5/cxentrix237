<?php

namespace App\Http\Resources;

use App\Models\Indicateur;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Indicateur
 */
class IndicateurResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id_indicateur,
            'id_module' => $this->id_module,
            'code' => $this->code,
            'libelle' => $this->libelle,
            'type' => ['code' => $this->type->value, 'libelle' => $this->type->libelle()],
            'sens' => ['code' => $this->sens->value, 'libelle' => $this->sens->libelle()],
            'unite' => $this->unite,
            'objectif' => $this->objectif === null ? null : (float) $this->objectif,
            'seuil' => (float) $this->seuil,
            'poids' => (float) $this->poids,
            'source' => $this->source,
            'cle_satisfaction' => $this->cle_satisfaction?->value,
            'actif' => $this->actif,
            'ordre' => $this->ordre,
            'dimension' => $this->whenLoaded('dimension', fn () => [
                'id' => $this->dimension->id_dimension,
                'code' => $this->dimension->code_dimension,
                'libelle' => $this->dimension->libelle,
            ]),
        ];
    }
}
