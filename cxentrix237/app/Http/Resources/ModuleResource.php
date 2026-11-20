<?php

namespace App\Http\Resources;

use App\Models\Module;
use App\Models\Ponderation;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Module
 */
class ModuleResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id_module,
            'code' => $this->code_module,
            'nom' => $this->nom_module,
            'description' => $this->description,
            'ponderations' => $this->whenLoaded('ponderations', fn () => $this->ponderations
                ->sortBy(fn (Ponderation $ponderation): string => $ponderation->dimension->code_dimension)
                ->map(fn (Ponderation $ponderation): array => [
                    'id_dimension' => $ponderation->id_dimension,
                    'code_dimension' => $ponderation->dimension->code_dimension,
                    'libelle' => $ponderation->dimension->libelle,
                    'poids' => (float) $ponderation->poids,
                ])->values()),
            'indicateurs_count' => $this->whenCounted('indicateurs'),
            'clients_count' => $this->whenCounted('clients'),
        ];
    }
}
