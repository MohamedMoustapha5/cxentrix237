<?php

namespace App\Policies;

use App\Models\Client;
use App\Models\Utilisateur;

/**
 * Cloisonnement : un utilisateur client n'accède qu'à son entreprise, le personnel RTA à toutes.
 */
class ClientPolicy
{
    public function viewAny(Utilisateur $utilisateur): bool
    {
        return true;
    }

    public function view(Utilisateur $utilisateur, Client $client): bool
    {
        return $utilisateur->peutAccederAuClient($client);
    }
}
