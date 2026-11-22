<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Enums\Role;
use App\Models\ActionCorrective;
use App\Models\Utilisateur;

/**
 * Accès au plan d'action : cloisonnement par client ; un responsable d'action ne voit que
 * les actions qui lui sont confiées ; création et modification par RTA et managers.
 */
class ActionCorrectivePolicy
{
    public function view(Utilisateur $utilisateur, ActionCorrective $action): bool
    {
        if (! $utilisateur->role->autorise(Permission::VoirPlanAction) || ! $utilisateur->peutAccederAuClient($this->idClient($action))) {
            return false;
        }

        return $utilisateur->role !== Role::ResponsableAction || $action->id_responsable === $utilisateur->id_utilisateur;
    }

    public function update(Utilisateur $utilisateur, ActionCorrective $action): bool
    {
        return $utilisateur->role->autorise(Permission::GererPlanAction)
            && $utilisateur->peutAccederAuClient($this->idClient($action));
    }

    private function idClient(ActionCorrective $action): int
    {
        return $action->loadMissing('evaluation.site')->evaluation->site->id_client;
    }
}
