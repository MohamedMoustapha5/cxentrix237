<?php

namespace App\Enums;

/**
 * Rôle d'un utilisateur de la plateforme.
 */
enum Role: string
{
    case SuperAdmin = 'SUPER_ADMIN';
    case Consultant = 'CONSULTANT';
    case Manager = 'MANAGER';
    case Direction = 'DIRECTION';
    case ResponsableAction = 'RESPONSABLE_ACTION';

    public function libelle(): string
    {
        return match ($this) {
            self::SuperAdmin => 'Super administrateur',
            self::Consultant => 'Consultant RTA',
            self::Manager => 'Manager',
            self::Direction => 'Direction',
            self::ResponsableAction => 'Responsable d\'action',
        };
    }

    /**
     * Les rôles internes à RTA ne sont rattachés à aucun client et voient tous les clients.
     */
    public function estInterneRta(): bool
    {
        return in_array($this, [self::SuperAdmin, self::Consultant], true);
    }

    /**
     * Matrice des droits par rôle (CDC §6.3).
     *
     * @return list<Permission>
     */
    public function permissions(): array
    {
        $consultation = [
            Permission::VoirTableauDeBord,
            Permission::VoirDimensions,
            Permission::VoirSatisfaction,
            Permission::VoirComparaisons,
        ];

        return match ($this) {
            self::SuperAdmin => Permission::cases(),
            self::Consultant => [...$consultation, Permission::RealiserEvaluations, Permission::VoirPlanAction, Permission::GererPlanAction, Permission::VerifierActions, Permission::VoirRapports],
            self::Manager => [...$consultation, Permission::VoirPlanAction, Permission::GererPlanAction, Permission::VoirRapports],
            self::Direction => [...$consultation, Permission::VoirRapports],
            self::ResponsableAction => [Permission::VoirPlanAction],
        };
    }

    public function autorise(Permission $permission): bool
    {
        return in_array($permission, $this->permissions(), true);
    }
}
