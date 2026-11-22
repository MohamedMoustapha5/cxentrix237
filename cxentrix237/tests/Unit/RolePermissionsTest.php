<?php

namespace Tests\Unit;

use App\Enums\Permission;
use App\Enums\Role;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class RolePermissionsTest extends TestCase
{
    /**
     * @return array<string, array{Role, list<Permission>}>
     */
    public static function matrice(): array
    {
        $consultation = [Permission::VoirTableauDeBord, Permission::VoirDimensions, Permission::VoirSatisfaction, Permission::VoirComparaisons];

        return [
            'super administrateur' => [Role::SuperAdmin, Permission::cases()],
            'consultant' => [Role::Consultant, [...$consultation, Permission::RealiserEvaluations, Permission::VoirPlanAction, Permission::GererPlanAction, Permission::VerifierActions, Permission::VoirRapports]],
            'manager' => [Role::Manager, [...$consultation, Permission::VoirPlanAction, Permission::GererPlanAction, Permission::VoirRapports]],
            'direction' => [Role::Direction, [...$consultation, Permission::VoirRapports]],
            'responsable d\'action' => [Role::ResponsableAction, [Permission::VoirPlanAction]],
        ];
    }

    /**
     * @param  list<Permission>  $permissionsAttendues
     */
    #[DataProvider('matrice')]
    public function test_chaque_role_a_exactement_ses_droits(Role $role, array $permissionsAttendues): void
    {
        foreach (Permission::cases() as $permission) {
            $this->assertSame(
                in_array($permission, $permissionsAttendues, true),
                $role->autorise($permission),
                "{$role->value} / {$permission->value}",
            );
        }
    }

    public function test_seul_le_personnel_rta_verifie_les_actions(): void
    {
        foreach (Role::cases() as $role) {
            $this->assertSame($role->estInterneRta(), $role->autorise(Permission::VerifierActions), $role->value);
        }
    }

    public function test_seul_le_super_administrateur_administre_le_referentiel_et_les_clients(): void
    {
        foreach (Role::cases() as $role) {
            $this->assertSame($role === Role::SuperAdmin, $role->autorise(Permission::AdministrerReferentiel), $role->value);
            $this->assertSame($role === Role::SuperAdmin, $role->autorise(Permission::AdministrerClients), $role->value);
        }
    }
}
