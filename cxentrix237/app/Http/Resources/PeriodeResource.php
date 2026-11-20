<?php

namespace App\Http\Resources;

use App\Models\Periode;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Periode
 */
class PeriodeResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id_periode,
            'mois' => $this->mois,
            'annee' => $this->annee,
            'trimestre' => $this->trimestre,
            'libelle' => $this->libelle(),
            'commencee' => ! $this->debut()->isFuture(),
        ];
    }
}
