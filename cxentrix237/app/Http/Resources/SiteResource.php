<?php

namespace App\Http\Resources;

use App\Models\Site;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Site
 */
class SiteResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id_site,
            'id_client' => $this->id_client,
            'nom_site' => $this->nom_site,
            'ville' => $this->ville,
            'adresse' => $this->adresse,
            'points_contact' => PointContactResource::collection($this->whenLoaded('pointsContact')),
            'evaluations_count' => $this->whenCounted('evaluations'),
        ];
    }
}
