<?php

namespace Tests\Feature\Api\V1;

use App\Enums\StatutEvaluation;
use App\Models\Evaluation;
use App\Models\Indicateur;
use App\Models\Periode;
use App\Models\Utilisateur;
use Database\Seeders\DemoDoualairSeeder;
use Database\Seeders\DemoEvaluationSeeder;
use Database\Seeders\ReferentielSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Cycle de vie d'une évaluation (figure 15) : Brouillon → Ouverte ⇄ En revue → Clôturée → Archivée.
 */
class CycleEvaluationApiTest extends TestCase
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

    private function id(string $code): int
    {
        return Indicateur::where('code', $code)->value('id_indicateur');
    }

    /**
     * Une action par non-conformité et une recommandation pour l'indicateur à surveiller (D5).
     */
    private function traiterLesPointsBloquants(): void
    {
        $responsable = Utilisateur::where('email', 'responsable@doualair.test')->value('id_utilisateur');

        foreach (['AV-D1-05', 'AV-D2-04', 'AV-D4-01', 'AV-D4-03'] as $code) {
            $this->postJson(route('api.v1.actions.store', $this->evaluation), [
                'description' => "Corriger {$code}",
                'priorite' => 'MOYENNE',
                'echeance' => '2026-12-15',
                'id_responsable' => $responsable,
                'id_indicateur' => $this->id($code),
            ])->assertCreated();
        }

        $this->postJson(route('api.v1.observations.store', $this->evaluation), [
            'type_obs' => 'RECOMMANDATION',
            'texte' => 'Faire un point hebdomadaire sur le plan d’action.',
            'id_indicateur' => $this->id('AV-D5-01'),
        ])->assertCreated();
    }

    public function test_la_revue_est_refusee_tant_que_des_points_restent_a_traiter(): void
    {
        $this->postJson(route('api.v1.evaluations.revue', $this->evaluation))
            ->assertConflict()
            ->assertJsonPath('message', "L'évaluation ne peut pas passer en revue : 5 point(s) à traiter.")
            ->assertJsonCount(5, 'details')
            ->assertJsonPath('details.0', 'AV-D1-05 · non conforme : créer une action corrective');

        $this->assertSame(StatutEvaluation::Ouverte, $this->evaluation->fresh()->statut);
    }

    public function test_parcours_complet_jusqu_a_la_cloture_qui_fige_les_resultats(): void
    {
        $this->traiterLesPointsBloquants();

        $this->postJson(route('api.v1.evaluations.revue', $this->evaluation))
            ->assertOk()
            ->assertJsonPath('data.statut.code', 'EN_REVUE')
            ->assertJsonPath('data.modifiable', false)
            ->assertJsonPath('data.transitions', ['corrections', 'cloturer']);

        $this->postJson(route('api.v1.evaluations.corrections', $this->evaluation))
            ->assertOk()
            ->assertJsonPath('data.statut.code', 'OUVERTE');

        $this->postJson(route('api.v1.evaluations.revue', $this->evaluation))->assertOk();

        $this->postJson(route('api.v1.evaluations.cloture', $this->evaluation))
            ->assertOk()
            ->assertJsonPath('data.statut.code', 'CLOTUREE')
            ->assertJsonPath('data.statut.figee', true)
            ->assertJsonPath('data.date_cloture', '2026-11-05')
            ->assertJsonPath('data.score_global', 74.81)
            ->assertJsonPath('data.transitions', [])
            ->assertJsonPath('data.controles', []);

        // Les résultats clôturés ne bougent plus, même si le référentiel change.
        Indicateur::where('code', 'AV-D1-01')->update(['seuil' => 85]);
        $this->postJson(route('api.v1.evaluations.calcul', $this->evaluation))->assertConflict();
        $this->putJson(route('api.v1.evaluations.mesures', $this->evaluation), ['mesures' => [['id_indicateur' => $this->id('AV-D1-01'), 'valeur' => 10]]])
            ->assertUnprocessable();

        $this->getJson(route('api.v1.evaluations.show', $this->evaluation))
            ->assertOk()
            ->assertJsonPath('data.score_global', 74.81)
            ->assertJsonPath('data.dimensions.0.indicateurs.0.statut.code', 'CONFORME');
    }

    public function test_ouvrir_un_brouillon_seulement_une_fois_la_periode_commencee(): void
    {
        $site = $this->evaluation->site;
        $novembre = $this->postJson(route('api.v1.evaluations.store', $site), ['id_periode' => Periode::where(['mois' => 11, 'annee' => 2026])->value('id_periode')])->json('data.id');
        $decembre = $this->postJson(route('api.v1.evaluations.store', $site), ['id_periode' => Periode::where(['mois' => 12, 'annee' => 2026])->value('id_periode')])->json('data.id');

        $this->postJson(route('api.v1.evaluations.ouverture', $decembre))
            ->assertConflict()
            ->assertJsonPath('message', "La période Décembre 2026 n'a pas encore commencé : l'évaluation ne peut pas être ouverte.");

        $this->postJson(route('api.v1.evaluations.ouverture', $novembre))
            ->assertOk()
            ->assertJsonPath('data.statut.code', 'OUVERTE')
            ->assertJsonPath('data.date_ouverture', '2026-11-05')
            ->assertJsonPath('data.modifiable', true)
            ->assertJsonPath('data.avancement.saisis', 0);

        $this->postJson(route('api.v1.evaluations.ouverture', $novembre))->assertConflict();
    }

    public function test_les_evaluations_cloturees_depuis_24_mois_sont_archivees(): void
    {
        $ancienne = Evaluation::factory()->create(['statut' => StatutEvaluation::Cloturee, 'date_cloture' => '2024-11-01']);
        $recente = Evaluation::factory()->create(['statut' => StatutEvaluation::Cloturee, 'date_cloture' => '2025-01-01']);

        $this->artisan('cxentrix:archiver')->assertSuccessful();

        $this->assertSame(StatutEvaluation::Archivee, $ancienne->fresh()->statut);
        $this->assertSame(StatutEvaluation::Cloturee, $recente->fresh()->statut);
        $this->assertSame(StatutEvaluation::Ouverte, $this->evaluation->fresh()->statut);
    }
}
