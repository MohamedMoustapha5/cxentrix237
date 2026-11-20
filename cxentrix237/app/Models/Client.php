<?php

namespace App\Models;

use Database\Factories\ClientFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Entreprise cliente de RTA.
 */
#[Table(name: 'client', key: 'id_client')]
#[Fillable(['raison_sociale', 'secteur', 'logo', 'email', 'telephone', 'actif'])]
class Client extends Model
{
    /** @use HasFactory<ClientFactory> */
    use HasFactory;

    protected $attributes = [
        'actif' => true,
    ];

    protected function casts(): array
    {
        return [
            'actif' => 'boolean',
        ];
    }

    /**
     * Clients que l'utilisateur a le droit de voir (cloisonnement client).
     */
    #[Scope]
    protected function visiblesPar(Builder $query, Utilisateur $utilisateur): Builder
    {
        if ($utilisateur->estInterneRta()) {
            return $query;
        }

        return $query->whereKey($utilisateur->id_client);
    }

    public function sites(): HasMany
    {
        return $this->hasMany(Site::class, 'id_client');
    }

    public function utilisateurs(): HasMany
    {
        return $this->hasMany(Utilisateur::class, 'id_client');
    }

    /**
     * Modules sectoriels souscrits par le client.
     */
    public function modules(): BelongsToMany
    {
        return $this->belongsToMany(Module::class, 'souscription', 'id_client', 'id_module')
            ->using(Souscription::class)
            ->withPivot('date_activation', 'actif');
    }
}
