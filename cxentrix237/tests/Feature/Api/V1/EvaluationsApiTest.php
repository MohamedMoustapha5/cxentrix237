<?php

namespace Tests\Feature\Api\V1;

use App\Models\Client;
use App\Models\Evaluation;
use App\Models\Periode;
use App\Models\Site;
use App\Models\Utilisateur;
use Database\Seeders\DemoDoualairSeeder;
use Database\Seeders\DemoEvaluationSeeder;
use Database\Seeders\ReferentielSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Liste, fiche et création des évaluations (UC06) sur l'évaluation de démonstration d'octobre 2026.
 */
class EvaluationsApiTest extends TestCase
{
    use RefreshDatabase;

    private Evaluation $evaluation;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-11-05 10:00:00');
        $this->seed([ReferentielSeeder::class, DemoDoualairSeeder::class, DemoEvaluationSeeder::class]);
        $this->evaluation = Evaluation::sole();
        Sanctum::actingAs(Utilisateur::where('email', 'consultant@cxentrix237.test')->sole());
    }

    private function periode(int $mois, int $annee = 2026): Periode
    {
        return Periode::where(['mois' => $mois, 'annee' => $annee])->sole();
    }

    public function test_liste_des_evaluations_d_un_client(): void
    {
        $this->getJson(route('api.v1.evaluations.index', $this->evaluation->site->id_client))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.score_global', 74.81)
            ->assertJsonPath('data.0.statut.code', 'OUVERTE')
            ->assertJsonPath('data.0.statut_global.code', 'CONFORME')
            ->assertJsonPath('data.0.periode.libelle', 'Octobre 2026')
            ->assertJsonPath('data.0.site.nom_site', 'Salon VIP DOUALAIR');
    }

    public function test_la_fiche_presente_la_grille_les_scores_et_les_points_bloquants(): void
    {
        $reponse = $this->getJson(route('api.v1.evaluations.show', $this->evaluation))
            ->assertOk()
            ->assertJsonPath('data.module.code', 'AVIATION')
            ->assertJsonPath('data.modifiable', true)
            ->assertJsonPath('data.transitions', ['recalculer', 'revue'])
            ->assertJsonCount(5, 'data.dimensions')
            ->assertJsonPath('data.dimensions.0.code', 'D1')
            ->assertJsonPath('data.dimensions.0.score', 83.74)
            ->assertJsonPath('data.avancement', ['saisis' => 13, 'total' => 13])
            ->assertJsonPath('data.satisfaction.CSAT.reponses', 50)
            ->assertJsonPath('data.plan_action', ['echues' => 5, 'dans_les_delais' => 3]);

        $indicateurs = collect($reponse->json('data.dimensions'))->flatMap(fn (array $dimension): array => $dimension['indicateurs'])->keyBy('code');
        $this->assertSame('QR', $indicateurs['AV-D2-01']['saisie']);
        $this->assertSame('PLAN_ACTION', $indicateurs['AV-D5-01']['saisie']);
        $this->assertSame('MANUELLE', $indicateurs['AV-D3-04']['saisie']);
        $this->assertTrue($indicateurs['AV-D3-04']['non_applicable']);
        $this->assertSame(['min' => -100, 'max' => 100], $indicateurs['AV-D2-02']['bornes']);

        $this->assertSame(
            ['AV-D1-05' => 'action', 'AV-D2-04' => 'action', 'AV-D4-01' => 'action', 'AV-D4-03' => 'action', 'AV-D5-01' => 'recommandation'],
            collect($reponse->json('data.controles'))->pluck('besoin', 'code')->all(),
        );
        $this->assertContains('Responsable d\'action', array_column($reponse->json('data.responsables'), 'role'));
        $this->assertNotContains('Consultant RTA', array_column($reponse->json('data.responsables'), 'role'));
    }

    public function test_creer_une_evaluation_brouillon_unique_par_site_et_periode(): void
    {
        $site = $this->evaluation->site;

        $this->postJson(route('api.v1.evaluations.store', $site), ['id_periode' => $this->periode(11)->id_periode])
            ->assertCreated()
            ->assertJsonPath('data.statut.code', 'BROUILLON')
            ->assertJsonPath('data.transitions', ['ouvrir', 'supprimer'])
            ->assertJsonPath('data.modifiable', false);

        $this->postJson(route('api.v1.evaluations.store', $site), ['id_periode' => $this->periode(10)->id_periode])
            ->assertJsonValidationErrors(['id_periode' => 'Une évaluation existe déjà pour ce site sur cette période.']);
    }

    public function test_un_client_sans_module_actif_ne_peut_pas_etre_evalue(): void
    {
        $site = Site::factory()->for(Client::factory(), 'client')->create();

        $this->postJson(route('api.v1.evaluations.store', $site), ['id_periode' => $this->periode(11)->id_periode])
            ->assertConflict()
            ->assertJsonPath('message', fn (string $message): bool => str_contains($message, 'exactement un module actif'));

        $this->assertSame(1, Evaluation::count());
    }

    public function test_seul_un_brouillon_peut_etre_supprime(): void
    {
        $this->deleteJson(route('api.v1.evaluations.destroy', $this->evaluation))->assertConflict();

        $brouillon = Evaluation::factory()->create(['id_site' => $this->evaluation->id_site, 'id_periode' => $this->periode(12)->id_periode]);
        $this->deleteJson(route('api.v1.evaluations.destroy', $brouillon))->assertNoContent();
        $this->assertModelMissing($brouillon);
    }

    public function test_les_utilisateurs_client_n_accedent_pas_aux_evaluations_terrain(): void
    {
        Sanctum::actingAs(Utilisateur::where('email', 'manager@doualair.test')->sole());

        $this->getJson(route('api.v1.evaluations.show', $this->evaluation))->assertForbidden();
        $this->getJson(route('api.v1.evaluations.index', $this->evaluation->site->id_client))->assertForbidden();
        $this->putJson(route('api.v1.evaluations.mesures', $this->evaluation), ['mesures' => []])->assertForbidden();
    }

    public function test_liste_des_periodes(): void
    {
        $this->getJson(route('api.v1.periodes.index'))
            ->assertOk()
            ->assertJsonCount(36, 'data')
            ->assertJsonPath('data.0.libelle', 'Janvier 2025')
            ->assertJsonPath('data.22.libelle', 'Novembre 2026')
            ->assertJsonPath('data.22.commencee', true)
            ->assertJsonPath('data.23.commencee', false);
    }
}
