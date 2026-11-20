<?php

namespace App\Http\Resources;

use App\Enums\Permission;
use App\Models\Utilisateur;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Utilisateur
 */
class UtilisateurResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id_utilisateur,
            'nom' => $this->nom,
            'prenom' => $this->prenom,
            'nom_complet' => $this->nomComplet(),
            'email' => $this->email,
            'role' => [
                'code' => $this->role->value,
                'libelle' => $this->role->libelle(),
            ],
            'est_interne_rta' => $this->role->estInterneRta(),
            'permissions' => array_map(fn (Permission $permission): string => $permission->value, $this->role->permissions()),
            'actif' => $this->actif,
            'est_bloque' => $this->estBloque(),
            'bloque_jusqua' => $this->bloque_jusqua?->toIso8601String(),
            'id_client' => $this->id_client,
            'derniere_connexion' => $this->derniere_connexion?->toIso8601String(),
            'client' => $this->whenLoaded('client', fn () => $this->client === null ? null : [
                'id' => $this->client->id_client,
                'raison_sociale' => $this->client->raison_sociale,
                'logo' => $this->client->logo,
            ]),
        ];
    }
}
