<?php

namespace App\Http\Resources;

use App\Models\Client;
use App\Models\Module;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Client
 */
class ClientResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id_client,
            'raison_sociale' => $this->raison_sociale,
            'secteur' => $this->secteur,
            'email' => $this->email,
            'telephone' => $this->telephone,
            'logo_url' => $this->logo === null ? null : route('api.v1.clients.logo', $this->resource, absolute: false).'?v='.substr(md5($this->logo), 0, 8),
            'actif' => $this->actif,
            'sites' => SiteResource::collection($this->whenLoaded('sites')),
            'modules' => $this->whenLoaded('modules', fn () => $this->modules
                ->filter(fn (Module $module): bool => (bool) $module->pivot->actif)
                ->map(fn (Module $module): array => [
                    'id' => $module->id_module,
                    'code' => $module->code_module,
                    'nom' => $module->nom_module,
                    'date_activation' => $module->pivot->date_activation?->toDateString(),
                ])->values()),
            'utilisateurs_count' => $this->whenCounted('utilisateurs'),
        ];
    }
}
