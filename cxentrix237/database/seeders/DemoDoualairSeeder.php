<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\Client;
use App\Models\Module;
use App\Models\PointContact;
use App\Models\Site;
use App\Models\Utilisateur;
use Illuminate\Database\Seeder;

/**
 * Données de démonstration : le client pilote DOUALAIR SA, son salon VIP,
 * deux points de collecte QR et un compte de test par rôle (mot de passe : « password »).
 */
class DemoDoualairSeeder extends Seeder
{
    public const MOT_DE_PASSE = 'password';

    public function run(): void
    {
        $client = Client::updateOrCreate(
            ['raison_sociale' => 'DOUALAIR SA'],
            ['secteur' => 'Aviation', 'email' => 'contact@doualair.test', 'telephone' => '+237 600 00 00 00', 'actif' => true],
        );

        $client->modules()->syncWithoutDetaching([
            Module::where('code_module', 'AVIATION')->value('id_module') => ['date_activation' => '2026-11-01', 'actif' => true],
        ]);

        $site = Site::updateOrCreate(
            ['id_client' => $client->id_client, 'nom_site' => 'Salon VIP DOUALAIR'],
            ['ville' => 'Douala', 'adresse' => 'Aéroport international de Douala'],
        );

        foreach (['doualair-entree' => 'Entrée du salon', 'doualair-restauration' => 'Espace restauration'] as $codeQr => $libelle) {
            PointContact::updateOrCreate(
                ['code_qr' => $codeQr],
                ['libelle' => $libelle, 'actif' => true, 'id_site' => $site->id_site],
            );
        }

        $comptes = [
            ['superadmin@cxentrix237.test', 'Admin', 'RTA', Role::SuperAdmin, null],
            ['consultant@cxentrix237.test', 'Consultant', 'RTA', Role::Consultant, null],
            ['manager@doualair.test', 'Manager', 'DOUALAIR', Role::Manager, $client->id_client],
            ['direction@doualair.test', 'Direction', 'DOUALAIR', Role::Direction, $client->id_client],
            ['responsable@doualair.test', 'Responsable', 'DOUALAIR', Role::ResponsableAction, $client->id_client],
        ];

        foreach ($comptes as [$email, $prenom, $nom, $role, $idClient]) {
            Utilisateur::updateOrCreate(
                ['email' => $email],
                [
                    'prenom' => $prenom,
                    'nom' => $nom,
                    'mot_de_passe' => self::MOT_DE_PASSE,
                    'role' => $role,
                    'actif' => true,
                    'id_client' => $idClient,
                ],
            );
        }
    }
}
