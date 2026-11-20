<?php

namespace Tests\Feature\Api\V1\Admin;

use App\Enums\Role;
use App\Enums\StatutEvaluation;
use App\Models\Client;
use App\Models\Evaluation;
use App\Models\Periode;
use App\Models\ReponseClient;
use App\Models\Utilisateur;
use Database\Seeders\DemoDoualairSeeder;
use Database\Seeders\DemoEvaluationSeeder;
use Database\Seeders\ReferentielSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Consultation et écart des réponses QR par l'administrateur (CDC §7.6), sur les 52 réponses de démonstration.
 */
class ReponsesAdminApiTest extends TestCase
{
    use RefreshDatabase;

    private Client $client;

    private Utilisateur $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-11-05 10:00:00');
        $this->seed([ReferentielSeeder::class, DemoDoualairSeeder::class, DemoEvaluationSeeder::class]);
        $this->client = Client::sole();
        $this->admin = Utilisateur::where('email', 'superadmin@cxentrix237.test')->sole();
        Sanctum::actingAs($this->admin);
    }

    /**
     * @param  array<string, mixed>  $filtres
     */
    private function lister(array $filtres = []): TestResponse
    {
        return $this->getJson(route('api.v1.reponses.index', ['client' => $this->client->id_client, ...$filtres]));
    }

    private function octobre(): int
    {
        return Periode::where(['mois' => 10, 'annee' => 2026])->value('id_periode');
    }

    public function test_liste_paginee_des_reponses_avec_le_resume_du_mois(): void
    {
        $site = $this->client->sites()->value('id_site');

        $this->lister(['site' => $site, 'periode' => $this->octobre()])
            ->assertOk()
            ->assertJsonCount(25, 'data')
            ->assertJsonPath('meta.total', 51)
            ->assertJsonPath('resume.CSAT.valeur', 70)
            ->assertJsonPath('resume.CSAT.reponses', 50)
            ->assertJsonPath('resume.NPS.echantillon_suffisant', true);

        $this->lister(['statut' => 'ecartees'])
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.motif_ecart', 'Doublon rapproché')
            ->assertJsonPath('data.0.point.site', 'Salon VIP DOUALAIR');

        $this->lister()->assertJsonPath('meta.total', 52)->assertJsonPath('resume', null);
    }

    public function test_les_reponses_contradictoires_sont_signalees_a_verifier(): void
    {
        $point = ReponseClient::value('id_point');
        $contradictoire = ReponseClient::create(['csat' => 5, 'nps' => 1, 'ces' => 6, 'id_point' => $point, 'date_reponse' => now()]);

        $this->lister(['statut' => 'a_verifier'])
            ->assertJsonPath('data.0.id', $contradictoire->id_reponse)
            ->assertJsonPath('data.0.a_verifier', true);
    }

    public function test_les_coordonnees_ne_sont_visibles_qu_avec_consentement(): void
    {
        $point = ReponseClient::value('id_point');
        ReponseClient::create(['csat' => 4, 'nps' => 8, 'ces' => 5, 'consentement' => false, 'contact' => 'cache@exemple.test', 'id_point' => $point, 'date_reponse' => now()]);
        ReponseClient::create(['csat' => 4, 'nps' => 8, 'ces' => 5, 'consentement' => true, 'contact' => 'visible@exemple.test', 'id_point' => $point, 'date_reponse' => now()->addMinute()]);

        $this->lister()
            ->assertJsonPath('data.0.contact', 'visible@exemple.test')
            ->assertJsonPath('data.1.contact', null);
    }

    public function test_ecarter_une_reponse_avec_motif_et_auteur_puis_la_reintegrer(): void
    {
        $evaluation = Evaluation::sole();
        $reponse = ReponseClient::retenues()->whereMonth('date_reponse', 10)->where('csat', 1)->firstOrFail();

        $this->postJson(route('api.v1.reponses.ecart', $reponse), [])
            ->assertJsonValidationErrors(['motif' => 'Indiquez pourquoi cette réponse est écartée.']);

        $this->postJson(route('api.v1.reponses.ecart', $reponse), ['motif' => 'Réponse de test du personnel'])
            ->assertOk()
            ->assertJsonPath('data.ecartee', true)
            ->assertJsonPath('data.ecartee_par', $this->admin->nomComplet());

        $this->assertNotEquals(74.81, (float) $evaluation->fresh()->score_global, 'Le CSAT de l’évaluation ouverte est recalculé.');

        $this->postJson(route('api.v1.reponses.reintegration', $reponse))
            ->assertOk()
            ->assertJsonPath('data.ecartee', false)
            ->assertJsonPath('data.motif_ecart', null);

        $this->assertEquals(74.81, $evaluation->fresh()->score_global);
    }

    public function test_les_reponses_d_un_mois_cloture_sont_figees(): void
    {
        Evaluation::query()->update(['statut' => StatutEvaluation::Cloturee]);
        $reponse = ReponseClient::retenues()->whereMonth('date_reponse', 10)->firstOrFail();

        $this->postJson(route('api.v1.reponses.ecart', $reponse), ['motif' => 'Test'])
            ->assertConflict()
            ->assertJsonPath('message', "L'évaluation de ce mois est « Clôturée » : ses réponses ne peuvent plus être modifiées.");
    }

    public function test_seul_l_administrateur_gere_les_reponses(): void
    {
        Sanctum::actingAs(Utilisateur::factory()->rta(Role::Consultant)->create());

        $this->lister()->assertForbidden();
        $this->postJson(route('api.v1.reponses.ecart', ReponseClient::value('id_reponse')), ['motif' => 'Test'])->assertForbidden();
    }

    public function test_les_points_de_contact_exposent_le_lien_et_l_image_du_qr(): void
    {
        $this->getJson(route('api.v1.clients.show', $this->client))
            ->assertOk()
            ->assertJsonPath('data.sites.0.points_contact.0.url_questionnaire', fn (string $url): bool => str_ends_with($url, '/q/doualair-entree') || str_ends_with($url, '/q/doualair-restauration'))
            ->assertJsonPath('data.sites.0.points_contact.0.qr_url', fn (string $url): bool => str_starts_with($url, '/api/v1/questionnaires/doualair-'));
    }
}
