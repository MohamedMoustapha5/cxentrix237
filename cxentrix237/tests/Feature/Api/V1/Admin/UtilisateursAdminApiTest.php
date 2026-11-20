<?php

namespace Tests\Feature\Api\V1\Admin;

use App\Enums\Role;
use App\Models\Client;
use App\Models\Utilisateur;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class UtilisateursAdminApiTest extends TestCase
{
    use RefreshDatabase;

    private Utilisateur $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = Utilisateur::factory()->rta(Role::SuperAdmin)->create();
        Sanctum::actingAs($this->admin);
    }

    private function donnees(array $surcharge = []): array
    {
        return [
            'nom' => 'Ngono',
            'prenom' => 'Alice',
            'email' => 'Alice.Ngono@Doualair.test',
            'role' => Role::Manager->value,
            'id_client' => Client::factory()->create()->id_client,
            'mot_de_passe' => 'Salon2026',
            ...$surcharge,
        ];
    }

    public function test_creer_un_utilisateur_client_qui_peut_ensuite_se_connecter(): void
    {
        $this->postJson(route('api.v1.utilisateurs.store'), $this->donnees())
            ->assertCreated()
            ->assertJsonPath('data.email', 'alice.ngono@doualair.test')
            ->assertJsonPath('data.role.code', 'MANAGER')
            ->assertJsonMissingPath('data.mot_de_passe');

        $this->assertTrue(Hash::check('Salon2026', Utilisateur::where('email', 'alice.ngono@doualair.test')->value('mot_de_passe')));
    }

    public function test_un_role_client_exige_un_client_et_un_role_rta_n_en_accepte_aucun(): void
    {
        $this->postJson(route('api.v1.utilisateurs.store'), $this->donnees(['id_client' => null]))
            ->assertJsonValidationErrors(['id_client' => 'Choisissez le client de cet utilisateur.']);

        $this->postJson(route('api.v1.utilisateurs.store'), $this->donnees(['role' => Role::Consultant->value]))
            ->assertJsonValidationErrors(['id_client' => 'Le personnel RTA ne doit être rattaché à aucun client.']);

        $this->postJson(route('api.v1.utilisateurs.store'), $this->donnees(['role' => Role::Consultant->value, 'id_client' => null]))
            ->assertCreated()
            ->assertJsonPath('data.client', null);
    }

    public function test_le_mot_de_passe_doit_etre_robuste_et_l_email_unique(): void
    {
        Utilisateur::factory()->create(['email' => 'pris@exemple.test']);

        $this->postJson(route('api.v1.utilisateurs.store'), $this->donnees(['mot_de_passe' => 'court', 'email' => 'pris@exemple.test']))
            ->assertJsonValidationErrors(['mot_de_passe', 'email']);

        $this->postJson(route('api.v1.utilisateurs.store'), $this->donnees(['mot_de_passe' => 'sanschiffre']))
            ->assertJsonValidationErrors(['mot_de_passe' => 'Le mot de passe doit contenir au moins un chiffre.']);
    }

    public function test_lister_les_utilisateurs_d_un_client_ou_de_l_equipe_rta(): void
    {
        $client = Client::factory()->create();
        Utilisateur::factory()->count(2)->create(['id_client' => $client->id_client]);
        Utilisateur::factory()->create();
        Utilisateur::factory()->rta()->create();

        $this->getJson(route('api.v1.utilisateurs.index', ['client' => $client->id_client]))->assertOk()->assertJsonCount(2, 'data');
        $this->getJson(route('api.v1.utilisateurs.index', ['equipe' => 'rta']))->assertOk()->assertJsonCount(2, 'data');
    }

    public function test_modifier_sans_mot_de_passe_conserve_l_ancien(): void
    {
        $utilisateur = Utilisateur::factory()->create(['email' => 'a@exemple.test']);

        $this->putJson(route('api.v1.utilisateurs.update', $utilisateur), [
            'nom' => 'Nouveau', 'prenom' => $utilisateur->prenom, 'email' => 'a@exemple.test',
            'role' => Role::Direction->value, 'id_client' => $utilisateur->id_client,
        ])->assertOk()->assertJsonPath('data.role.code', 'DIRECTION');

        $this->assertTrue(Hash::check('password', $utilisateur->fresh()->mot_de_passe));
    }

    public function test_desactiver_un_compte_ferme_ses_sessions(): void
    {
        $utilisateur = Utilisateur::factory()->create();
        $utilisateur->createToken('session');

        $this->putJson(route('api.v1.utilisateurs.update', $utilisateur), [
            'nom' => $utilisateur->nom, 'prenom' => $utilisateur->prenom, 'email' => $utilisateur->email,
            'role' => $utilisateur->role->value, 'id_client' => $utilisateur->id_client, 'actif' => false,
        ])->assertOk()->assertJsonPath('data.actif', false);

        $this->assertSame(0, $utilisateur->tokens()->count());
    }

    public function test_le_super_administrateur_ne_peut_pas_se_desactiver_ni_changer_son_role(): void
    {
        $this->putJson(route('api.v1.utilisateurs.update', $this->admin), [
            'nom' => $this->admin->nom, 'prenom' => $this->admin->prenom, 'email' => $this->admin->email,
            'role' => Role::Consultant->value, 'actif' => false,
        ])->assertJsonValidationErrors(['role', 'actif']);

        $this->assertSame(Role::SuperAdmin, $this->admin->fresh()->role);
    }

    public function test_debloquer_un_compte(): void
    {
        $utilisateur = Utilisateur::factory()->create(['bloque_jusqua' => now()->addMinutes(10), 'tentatives_echouees' => 0]);

        $this->postJson(route('api.v1.utilisateurs.deblocage', $utilisateur))
            ->assertOk()
            ->assertJsonPath('data.est_bloque', false);

        $this->assertNull($utilisateur->fresh()->bloque_jusqua);
    }
}
