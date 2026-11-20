<?php

namespace App\Http\Resources;

use App\Models\PointContact;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin PointContact
 */
class PointContactResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id_point,
            'id_site' => $this->id_site,
            'libelle' => $this->libelle,
            'code_qr' => $this->code_qr,
            'url_questionnaire' => $this->urlQuestionnaire(),
            'qr_url' => route('api.v1.questionnaires.qr', $this->code_qr, absolute: false),
            'actif' => $this->actif,
            'reponses_count' => $this->whenCounted('reponses'),
        ];
    }
}
