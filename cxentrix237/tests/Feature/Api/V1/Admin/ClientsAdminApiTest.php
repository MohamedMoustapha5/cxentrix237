<?php

namespace Tests\Feature\Api\V1\Admin;

use App\Enums\Role;
use App\Models\Client;
use App\Models\Evaluation;
use App\Models\Module;
use App\Models\PointContact;
use App\Models\ReponseClient;
use App\Models\Site;
use App\Models\Utilisateur;
use Database\Seeders\ReferentielSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ClientsAdminApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Sanctum::actingAs(Utilisateur::factory()->rta(Role::SuperAdmin)->create());
    }

    public function test_seul_le_super_administrateur_administre_les_clients(): void
    {
        $client = Client::factory()->create();

        foreach ([Role::Consultant, Role::Manager] as $role) {
            Sanctum::actingAs(Utilisateur::factory()->role($role)->create(['id_client' => $role->estInterneRta() ? null : $client->id_client]));

            $this->postJson(route('api.v1.clients.store'), ['raison_sociale' => 'X', 'secteur' => 'Aviation'])->assertForbidden();
            $this->putJson(route('api.v1.clients.update', $client), ['raison_sociale' => 'X', 'secteur' => 'Aviation'])->assertForbidden();
            $this->postJson(route('api.v1.sites.store', $client), ['nom_site' => 'X', 'ville' => 'Douala'])->assertForbidden();
            $this->getJson(route('api.v1.utilisateurs.index'))->assertForbidden();
        }
    }

    public function test_creer_et_modifier_un_client(): void
    {
        $id = $this->postJson(route('api.v1.clients.store'), [
            'raison_sociale' => 'Hôtel du Wouri',
            'secteur' => 'Hôtellerie',
            'email' => 'contact@wouri.test',
        ])->assertCreated()->assertJsonPath('data.actif', true)->json('data.id');

        $this->putJson(route('api.v1.clients.update', $id), [
            'raison_sociale' => 'Hôtel du Wouri SA',
            'secteur' => 'Hôtellerie',
            'actif' => false,
        ])->assertOk()->assertJsonPath('data.raison_sociale', 'Hôtel du Wouri SA')->assertJsonPath('data.actif', false);
    }

    public function test_la_raison_sociale_est_obligatoire_et_unique(): void
    {
        Client::factory()->create(['raison_sociale' => 'DOUALAIR SA']);

        $this->postJson(route('api.v1.clients.store'), ['raison_sociale' => 'DOUALAIR SA', 'secteur' => 'Aviation'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['raison_sociale' => 'Cette valeur de raison sociale est déjà utilisée.']);

        $this->postJson(route('api.v1.clients.store'), [])
            ->assertJsonValidationErrors(['raison_sociale' => 'Le champ raison sociale est obligatoire.', 'secteur']);
    }

    public function test_televerser_un_logo_puis_l_afficher_publiquement(): void
    {
        Storage::fake('local');
        $client = Client::factory()->create();

        $url = $this->postJson(route('api.v1.clients.logo.store', $client), ['logo' => UploadedFile::fake()->image('logo.png', 200, 200)])
            ->assertOk()
            ->json('data.logo_url');

        $this->assertStringStartsWith('/api/v1/clients/'.$client->id_client.'/logo', $url);
        Storage::disk('local')->assertExists($client->fresh()->logo);

        $this->app['auth']->forgetGuards();
        $this->get(route('api.v1.clients.logo', $client))->assertOk();
    }

    public function test_un_logo_svg_ou_trop_lourd_est_refuse(): void
    {
        Storage::fake('local');
        $client = Client::factory()->create();

        $this->postJson(route('api.v1.clients.logo.store', $client), ['logo' => UploadedFile::fake()->create('logo.svg', 10, 'image/svg+xml')])
            ->assertJsonValidationErrors('logo');
        $this->postJson(route('api.v1.clients.logo.store', $client), ['logo' => UploadedFile::fake()->image('logo.png')->size(3000)])
            ->assertJsonValidationErrors('logo');
    }

    public function test_activer_et_desactiver_des_modules_conserve_l_historique(): void
    {
        $this->seed(ReferentielSeeder::class);
        $client = Client::factory()->create();
        [$aviation, $banking] = [Module::where('code_module', 'AVIATION')->value('id_module'), Module::where('code_module', 'BANKING')->value('id_module')];

        $this->putJson(route('api.v1.clients.modules', $client), ['modules' => [$aviation, $banking]])
            ->assertOk()
            ->assertJsonCount(2, 'data.modules');

        $this->putJson(route('api.v1.clients.modules', $client), ['modules' => [$aviation]])
            ->assertOk()
            ->assertJsonCount(1, 'data.modules')
            ->assertJsonPath('data.modules.0.code', 'AVIATION');

        $this->assertDatabaseHas('souscription', ['id_client' => $client->id_client, 'id_module' => $banking, 'actif' => false]);
    }

    public function test_gerer_les_sites_d_un_client(): void
    {
        $client = Client::factory()->create();

        $id = $this->postJson(route('api.v1.sites.store', $client), ['nom_site' => 'Salon VIP Yaoundé', 'ville' => 'Yaoundé'])
            ->assertCreated()
            ->json('data.id');

        $this->putJson(route('api.v1.sites.update', $id), ['nom_site' => 'Salon VIP Nsimalen', 'ville' => 'Yaoundé'])
            ->assertOk()
            ->assertJsonPath('data.nom_site', 'Salon VIP Nsimalen');

        $this->deleteJson(route('api.v1.sites.destroy', $id))->assertNoContent();
        $this->assertDatabaseMissing('site', ['id_site' => $id]);
    }

    public function test_un_site_deja_evalue_ne_peut_pas_etre_supprime(): void
    {
        $evaluation = Evaluation::factory()->create();

        $this->deleteJson(route('api.v1.sites.destroy', $evaluation->id_site))->assertConflict();
        $this->assertDatabaseHas('site', ['id_site' => $evaluation->id_site]);
    }

    public function test_un_point_de_contact_recoit_un_code_qr_unique_genere(): void
    {
        $site = Site::factory()->create();

        $premier = $this->postJson(route('api.v1.points-contact.store', $site), ['libelle' => 'Entrée', 'code_qr' => 'force'])
            ->assertCreated()
            ->assertJsonPath('data.actif', true)
            ->json('data.code_qr');
        $second = $this->postJson(route('api.v1.points-contact.store', $site), ['libelle' => 'Bar'])->json('data.code_qr');

        $this->assertMatchesRegularExpression('/^[a-z0-9]{10}$/', $premier);
        $this->assertNotSame($premier, $second);
    }

    public function test_un_point_avec_des_reponses_se_desactive_mais_ne_se_supprime_pas(): void
    {
        $point = PointContact::factory()->create();
        ReponseClient::create(['csat' => 5, 'date_reponse' => now(), 'id_point' => $point->id_point]);

        $this->deleteJson(route('api.v1.points-contact.destroy', $point))->assertConflict();

        $this->putJson(route('api.v1.points-contact.update', $point), ['actif' => false])
            ->assertOk()
            ->assertJsonPath('data.actif', false)
            ->assertJsonPath('data.libelle', $point->libelle);
    }

    public function test_la_fiche_d_un_client_detaille_sites_points_et_reponses(): void
    {
        $point = PointContact::factory()->create();
        ReponseClient::create(['csat' => 5, 'date_reponse' => now(), 'id_point' => $point->id_point]);

        $this->getJson(route('api.v1.clients.show', $point->site->id_client))
            ->assertOk()
            ->assertJsonPath('data.sites.0.points_contact.0.reponses_count', 1)
            ->assertJsonPath('data.sites.0.evaluations_count', 0);
    }
}
