<?php

namespace Tests\Feature\Api\V1;

use App\Enums\Role;
use App\Models\Utilisateur;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SessionApiTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array{0: Utilisateur, 1: string}
     */
    private function utilisateurAvecJeton(array $attributs = []): array
    {
        $utilisateur = Utilisateur::factory()->create($attributs);

        return [$utilisateur, $utilisateur->createToken('test')->plainTextToken];
    }

    public function test_le_profil_exige_une_authentification(): void
    {
        $this->getJson(route('api.v1.auth.moi'))->assertUnauthorized();
    }

    public function test_le_profil_renvoie_le_role_les_droits_et_le_client(): void
    {
        [$utilisateur, $jeton] = $this->utilisateurAvecJeton(['role' => Role::Direction]);

        $this->withToken($jeton)->getJson(route('api.v1.auth.moi'))
            ->assertOk()
            ->assertJsonPath('data.role.code', 'DIRECTION')
            ->assertJsonPath('data.est_interne_rta', false)
            ->assertJsonPath('data.client.raison_sociale', $utilisateur->client->raison_sociale)
            ->assertJsonPath('data.permissions', ['voir_tableau_de_bord', 'voir_dimensions', 'voir_satisfaction', 'voir_comparaisons', 'voir_rapports'])
            ->assertJsonMissingPath('data.mot_de_passe');
    }

    public function test_la_deconnexion_revoque_le_jeton(): void
    {
        [, $jeton] = $this->utilisateurAvecJeton();

        $this->withToken($jeton)->postJson(route('api.v1.auth.deconnexion'))->assertNoContent();
        $this->assertDatabaseCount('personal_access_tokens', 0);

        $this->app['auth']->forgetGuards();
        $this->withToken($jeton)->getJson(route('api.v1.auth.moi'))->assertUnauthorized();
    }

    public function test_un_jeton_expire_est_refuse(): void
    {
        $utilisateur = Utilisateur::factory()->create();
        $jeton = $utilisateur->createToken('test', ['*'], now()->addHours(12))->plainTextToken;

        $this->travel(13)->hours();

        $this->withToken($jeton)->getJson(route('api.v1.auth.moi'))->assertUnauthorized();
    }

    public function test_un_compte_desactive_apres_connexion_perd_son_acces(): void
    {
        [$utilisateur, $jeton] = $this->utilisateurAvecJeton();
        $utilisateur->update(['actif' => false]);

        $this->withToken($jeton)->getJson(route('api.v1.auth.moi'))
            ->assertForbidden()
            ->assertJsonPath('message', 'Ce compte est désactivé. Contactez votre administrateur.')
            ->assertJsonPath('code', 'COMPTE_INACTIF');

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_les_utilisateurs_d_un_client_desactive_apres_connexion_perdent_leur_acces(): void
    {
        [$utilisateur, $jeton] = $this->utilisateurAvecJeton();
        $utilisateur->client->update(['actif' => false]);

        $this->withToken($jeton)->getJson(route('api.v1.auth.moi'))->assertForbidden();
    }
}
