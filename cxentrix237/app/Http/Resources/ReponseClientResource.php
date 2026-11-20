<?php

namespace App\Http\Resources;

use App\Models\ReponseClient;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Réponse QR vue par l'administrateur. Les coordonnées ne sont exposées que si le répondant
 * a consenti à être recontacté.
 *
 * @mixin ReponseClient
 */
class ReponseClientResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id_reponse,
            'date_reponse' => $this->date_reponse->toIso8601String(),
            'csat' => $this->csat,
            'nps' => $this->nps,
            'ces' => $this->ces,
            'commentaire' => $this->commentaire,
            'consentement' => $this->consentement,
            'contact' => $this->consentement ? $this->contact : null,
            'a_verifier' => $this->estAVerifier(),
            'ecartee' => $this->ecartee,
            'motif_ecart' => $this->motif_ecart,
            'date_ecart' => $this->date_ecart?->toIso8601String(),
            'ecartee_par' => $this->whenLoaded('ecarteePar', fn () => $this->ecarteePar?->nomComplet()),
            'point' => $this->whenLoaded('pointContact', fn () => [
                'id' => $this->pointContact->id_point,
                'libelle' => $this->pointContact->libelle,
                'site' => $this->pointContact->relationLoaded('site') ? $this->pointContact->site->nom_site : null,
            ]),
        ];
    }
}
