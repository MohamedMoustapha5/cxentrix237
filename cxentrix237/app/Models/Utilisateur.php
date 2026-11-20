<?php

namespace App\Models;

use App\Enums\Role;
use Database\Factories\UtilisateurFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

/**
 * Personne disposant d'un compte. Le personnel RTA n'est rattaché à aucun client.
 */
#[Table(name: 'utilisateur', key: 'id_utilisateur')]
#[Fillable(['nom', 'prenom', 'email', 'mot_de_passe', 'role', 'actif', 'id_client'])]
#[Hidden(['mot_de_passe', 'remember_token'])]
class Utilisateur extends Authenticatable
{
    /** @use HasFactory<UtilisateurFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    protected $authPasswordName = 'mot_de_passe';

    protected function casts(): array
    {
        return [
            'mot_de_passe' => 'hashed',
            'role' => Role::class,
            'actif' => 'boolean',
            'tentatives_echouees' => 'integer',
            'bloque_jusqua' => 'datetime',
            'derniere_connexion' => 'datetime',
        ];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class, 'id_client');
    }

    /**
     * Évaluations créées par l'utilisateur.
     */
    public function evaluations(): HasMany
    {
        return $this->hasMany(Evaluation::class, 'id_utilisateur');
    }

    /**
     * Actions correctives dont l'utilisateur est responsable.
     */
    public function actionsCorrectives(): HasMany
    {
        return $this->hasMany(ActionCorrective::class, 'id_responsable');
    }

    public function nomComplet(): string
    {
        return "{$this->prenom} {$this->nom}";
    }

    public function estBloque(): bool
    {
        return $this->bloque_jusqua !== null && $this->bloque_jusqua->isFuture();
    }

    public function estInterneRta(): bool
    {
        return $this->role->estInterneRta();
    }

    /**
     * Cloisonnement client : le personnel RTA accède à tous les clients, les autres au leur uniquement.
     */
    public function peutAccederAuClient(Client|int $client): bool
    {
        if ($this->estInterneRta()) {
            return true;
        }

        $idClient = $client instanceof Client ? $client->id_client : $client;

        return $this->id_client !== null && $this->id_client === $idClient;
    }
}
