<?php

namespace Tests\Feature\Api\V1;

use App\Models\Client;
use App\Models\Utilisateur;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\PersonalAccessToken;
use Tests\TestCase;

class ConnexionApiTest extends TestCase
{
    use RefreshDatabase;

    private function connexion(string $email, string $motDePasse = 'password', array $extra = []): TestResponse
    {
        return $this->postJson(route('api.v1.auth.connexion'), ['email' => $email, 'mot_de_passe' => $motDePasse, ...$extra]);
    }

    public function test_un_utilisateur_actif_se_connecte_et_recoit_un_jeton(): void
    {
        $this->freezeSecond();
        $utilisateur = Utilisateur::factory()->create(['email' => 'manager@exemple.test', 'tentatives_echouees' => 3]);

        $this->connexion('Manager@Exemple.test')
            ->assertOk()
            ->assertJsonStructure(['jeton', 'utilisateur' => ['id', 'nom_complet', 'role' => ['code', 'libelle'], 'permissions', 'client']])
            ->assertJsonPath('utilisateur.id', $utilisateur->id_utilisateur)
            ->assertJsonPath('utilisateur.client.id', $utilisateur->id_client);

        $utilisateur->refresh();
        $this->assertSame(0, $utilisateur->tentatives_echouees);
        $this->assertTrue($utilisateur->derniere_connexion->equalTo(now()));
    }

    public function test_le_jeton_dure_12_heures_ou_30_jours_avec_se_souvenir_de_moi(): void
    {
        $this->freezeSecond();
        Utilisateur::factory()->create(['email' => 'a@exemple.test']);

        $this->connexion('a@exemple.test')->assertOk();
        $this->connexion('a@exemple.test', extra: ['se_souvenir' => true])->assertOk();

        $expirations = PersonalAccessToken::orderBy('id')->pluck('expires_at');
        $this->assertTrue($expirations[0]->equalTo(now()->addHours(12)));
        $this->assertTrue($expirations[1]->equalTo(now()->addDays(30)));
    }

    public function test_un_mauvais_mot_de_passe_incremente_le_compteur_et_annonce_les_tentatives_restantes(): void
    {
        $utilisateur = Utilisateur::factory()->create(['email' => 'a@exemple.test']);

        $this->connexion('a@exemple.test', 'mauvais')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email' => 'Il vous reste 4 tentatives']);

        $this->assertSame(1, $utilisateur->fresh()->tentatives_echouees);
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_une_adresse_inconnue_renvoie_le_meme_message_generique(): void
    {
        $this->connexion('inconnu@exemple.test')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email' => 'Adresse e-mail ou mot de passe incorrect.']);
    }

    public function test_le_cinquieme_echec_consecutif_bloque_le_compte_15_minutes(): void
    {
        $this->freezeSecond();
        $utilisateur = Utilisateur::factory()->create(['email' => 'a@exemple.test']);

        foreach (range(1, 4) as $essai) {
            $this->connexion('a@exemple.test', 'mauvais')->assertUnprocessable();
        }

        $this->connexion('a@exemple.test', 'mauvais')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email' => 'Compte bloqué après 5 tentatives échouées']);

        $this->assertTrue($utilisateur->fresh()->bloque_jusqua->equalTo(now()->addMinutes(15)));
    }

    public function test_un_compte_bloque_refuse_meme_le_bon_mot_de_passe_jusqu_a_la_fin_du_blocage(): void
    {
        $utilisateur = Utilisateur::factory()->create(['email' => 'a@exemple.test', 'bloque_jusqua' => now()->addMinutes(15)]);

        $this->connexion('a@exemple.test')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email' => 'Compte bloqué']);

        $this->travel(14)->minutes();
        $this->connexion('a@exemple.test')->assertUnprocessable();

        $this->travel(2)->minutes();
        $this->connexion('a@exemple.test')->assertOk();
        $this->assertNull($utilisateur->fresh()->bloque_jusqua);
    }

    public function test_une_connexion_reussie_remet_le_compteur_d_echecs_a_zero(): void
    {
        $utilisateur = Utilisateur::factory()->create(['email' => 'a@exemple.test']);

        foreach (range(1, 4) as $essai) {
            $this->connexion('a@exemple.test', 'mauvais');
        }
        $this->connexion('a@exemple.test')->assertOk();
        $this->connexion('a@exemple.test', 'mauvais')
            ->assertJsonValidationErrors(['email' => 'Il vous reste 4 tentatives']);

        $this->assertNull($utilisateur->fresh()->bloque_jusqua);
    }

    public function test_un_compte_desactive_est_refuse(): void
    {
        Utilisateur::factory()->inactif()->create(['email' => 'a@exemple.test']);

        $this->connexion('a@exemple.test')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email' => 'Ce compte est désactivé.']);

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_l_utilisateur_d_un_client_desactive_est_refuse(): void
    {
        Utilisateur::factory()->create(['email' => 'a@exemple.test', 'id_client' => Client::factory()->inactif()]);

        $this->connexion('a@exemple.test')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email' => 'L\'accès de votre entreprise est suspendu.']);
    }

    public function test_les_champs_sont_obligatoires(): void
    {
        $this->postJson(route('api.v1.auth.connexion'), [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'email' => 'Saisissez votre adresse e-mail.',
                'mot_de_passe' => 'Saisissez votre mot de passe.',
            ]);
    }

    public function test_les_tentatives_sont_limitees_a_10_par_minute(): void
    {
        foreach (range(1, 10) as $essai) {
            $this->connexion('inconnu@exemple.test')->assertUnprocessable();
        }

        $this->connexion('inconnu@exemple.test')->assertTooManyRequests();
    }
}
