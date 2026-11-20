<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Client;
use App\Models\Utilisateur;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class DemoDoualairSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
    }

    public function test_le_client_pilote_a_son_salon_ses_points_qr_et_le_module_aviation(): void
    {
        $client = Client::with(['sites.pointsContact', 'modules'])->where('raison_sociale', 'DOUALAIR SA')->firstOrFail();

        $this->assertSame(['Salon VIP DOUALAIR'], $client->sites->pluck('nom_site')->all());
        $this->assertCount(2, $client->sites->first()->pointsContact);
        $this->assertSame(['AVIATION'], $client->modules->pluck('code_module')->all());
        $this->assertTrue($client->modules->first()->pivot->actif);
    }

    public function test_il_existe_un_compte_par_role_avec_le_bon_rattachement_client(): void
    {
        $utilisateurs = Utilisateur::all()->keyBy(fn (Utilisateur $utilisateur): string => $utilisateur->role->value);

        $this->assertCount(count(Role::cases()), $utilisateurs);

        foreach (Role::cases() as $role) {
            $utilisateur = $utilisateurs[$role->value];

            if ($role->estInterneRta()) {
                $this->assertNull($utilisateur->id_client, $role->value);
            } else {
                $this->assertNotNull($utilisateur->id_client, $role->value);
            }
        }
    }

    public function test_le_mot_de_passe_est_hache_et_verifiable_par_le_systeme_d_authentification(): void
    {
        $utilisateur = Utilisateur::where('email', 'manager@doualair.test')->firstOrFail();

        $this->assertNotSame('password', $utilisateur->mot_de_passe);
        $this->assertTrue(Auth::validate(['email' => 'manager@doualair.test', 'password' => 'password']));
        $this->assertFalse(Auth::validate(['email' => 'manager@doualair.test', 'password' => 'mauvais']));
        $this->assertArrayNotHasKey('mot_de_passe', $utilisateur->toArray());
    }
}
