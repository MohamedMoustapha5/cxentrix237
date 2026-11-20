<?php

namespace Tests\Feature;

use App\Enums\Statut;
use App\Enums\StatutEvaluation;
use App\Models\Client;
use App\Models\Evaluation;
use App\Models\Indicateur;
use App\Models\Mesure;
use App\Models\Periode;
use App\Models\ReponseClient;
use App\Models\Site;
use App\Services\CalculEvaluationService;
use Database\Seeders\DemoDoualairSeeder;
use Database\Seeders\DemoEvaluationSeeder;
use Database\Seeders\ReferentielSeeder;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Recette R1 : l'évaluation de démonstration d'octobre 2026 comparée au calcul manuel
 * documenté dans DemoEvaluationSeeder.
 */
class CalculEvaluationTest extends TestCase
{
    use RefreshDatabase;

    private Evaluation $evaluation;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-11-05 10:00:00');
        $this->seed([ReferentielSeeder::class, DemoDoualairSeeder::class, DemoEvaluationSeeder::class]);
        $this->evaluation = Evaluation::sole();
    }

    private function calculer(): array
    {
        return app(CalculEvaluationService::class)->calculer($this->evaluation->fresh());
    }

    private function mesure(string $code): Mesure
    {
        return Mesure::where('id_evaluation', $this->evaluation->id_evaluation)
            ->where('id_indicateur', Indicateur::where('code', $code)->value('id_indicateur'))
            ->sole();
    }

    /**
     * @return array<string, array{score: float, statut: Statut}>
     */
    private function scoresDimensions(): array
    {
        return $this->evaluation->scoresDimension()->with('dimension')->get()
            ->mapWithKeys(fn ($score): array => [$score->dimension->code_dimension => ['score' => (float) $score->score, 'statut' => $score->statut]])
            ->sortKeys()
            ->all();
    }

    public function test_r1_le_score_global_et_les_scores_par_dimension_correspondent_au_calcul_manuel(): void
    {
        $this->assertEquals(74.81, $this->evaluation->score_global);

        $this->assertSame([
            'D1' => ['score' => 83.74, 'statut' => Statut::Conforme],
            'D2' => ['score' => 78.18, 'statut' => Statut::Conforme],
            'D3' => ['score' => 91.67, 'statut' => Statut::Excellence],
            'D4' => ['score' => 50.0, 'statut' => Statut::NonConforme],
            'D5' => ['score' => 60.0, 'statut' => Statut::ASurveiller],
        ], $this->scoresDimensions());
    }

    public function test_r1_scores_et_statuts_des_indicateurs(): void
    {
        $attendus = [
            'AV-D1-01' => [80.0, Statut::Conforme],
            'AV-D1-02' => [96.84, Statut::Excellence],
            'AV-D1-05' => [50.0, Statut::NonConforme],
            'AV-D2-01' => [82.35, Statut::Conforme],
            'AV-D2-02' => [92.86, Statut::Excellence],
            'AV-D2-03' => [87.5, Statut::Excellence],
            'AV-D2-04' => [50.0, Statut::NonConforme],
            'AV-D3-01' => [75.0, Statut::Conforme],
            'AV-D4-03' => [25.0, Statut::NonConforme],
            'AV-D5-01' => [60.0, Statut::ASurveiller],
        ];

        foreach ($attendus as $code => [$score, $statut]) {
            $mesure = $this->mesure($code);
            $this->assertEquals($score, $mesure->score, $code);
            $this->assertSame($statut, $mesure->statut, $code);
        }

        $nonApplicable = $this->mesure('AV-D3-04');
        $this->assertNull($nonApplicable->score);
        $this->assertNull($nonApplicable->statut);
    }

    public function test_r2_les_indicateurs_de_satisfaction_viennent_des_50_reponses_qr_retenues(): void
    {
        $resultat = $this->calculer();

        $this->assertEquals(70, $this->mesure('AV-D2-01')->valeur);
        $this->assertEquals(30, $this->mesure('AV-D2-02')->valeur);
        $this->assertEquals(70, $this->mesure('AV-D2-03')->valeur);

        foreach (['CSAT', 'NPS', 'CES'] as $cle) {
            $this->assertSame(50, $resultat['satisfaction'][$cle]['reponses'], $cle);
            $this->assertTrue($resultat['satisfaction'][$cle]['echantillon_suffisant'], $cle);
        }
    }

    public function test_sous_30_reponses_l_echantillon_est_insuffisant_mais_reste_calcule(): void
    {
        ReponseClient::where('ecartee', false)->limit(25)->get()->each->delete();

        $resultat = $this->calculer();

        $this->assertSame(25, $resultat['satisfaction']['CSAT']['reponses']);
        $this->assertFalse($resultat['satisfaction']['CSAT']['echantillon_suffisant']);
        $this->assertNotNull($resultat['satisfaction']['CSAT']['valeur']);
    }

    public function test_sans_action_echue_d5_est_exclue_et_son_poids_redistribue(): void
    {
        $this->evaluation->actionsCorrectives()->delete();

        $resultat = $this->calculer();

        $this->assertSame(76.46, $resultat['score_global']);
        $this->assertNull($resultat['dimensions']['D5']['score']);
        $this->assertArrayNotHasKey('D5', $this->scoresDimensions());
        $this->assertNull($this->mesure('AV-D5-01')->score);
    }

    public function test_les_actions_dont_l_echeance_n_est_pas_passee_ne_comptent_pas(): void
    {
        $this->travelTo('2026-10-21 08:00:00');

        $resultat = $this->calculer();

        // Échéances passées au 21 octobre : 10, 12, 15 et 20 octobre ; 3 vérifiées à temps sur 4.
        $this->assertSame(['echues' => 4, 'dans_les_delais' => 3], $resultat['actions']);
        $this->assertSame(75.0, $resultat['dimensions']['D5']['score']);
    }

    public function test_modifier_une_saisie_puis_recalculer_met_a_jour_les_scores(): void
    {
        Mesure::where('id_evaluation', $this->evaluation->id_evaluation)
            ->where('id_indicateur', Indicateur::where('code', 'AV-D1-05')->value('id_indicateur'))
            ->update(['valeur' => 90]);

        $resultat = $this->calculer();

        // D1 = (80 + 96,84 + 100 + 91,84 + 100) ÷ 5 = 93,74 ; global = (2343,5 + 5387,9) ÷ 100 = 77,31
        $this->assertSame(93.74, $resultat['dimensions']['D1']['score']);
        $this->assertSame(Statut::Excellence, $resultat['dimensions']['D1']['statut']);
        $this->assertSame(77.31, $resultat['score_global']);
        $this->assertEquals(77.31, $this->evaluation->fresh()->score_global);
    }

    public function test_une_evaluation_cloturee_est_figee(): void
    {
        $this->evaluation->update(['statut' => StatutEvaluation::Cloturee]);
        Mesure::where('id_evaluation', $this->evaluation->id_evaluation)->update(['valeur' => 0]);

        try {
            $this->calculer();
            $this->fail('Le calcul d\'une évaluation clôturée doit être refusé.');
        } catch (DomainException $exception) {
            $this->assertStringContainsString('figés', $exception->getMessage());
        }

        $this->assertEquals(74.81, $this->evaluation->fresh()->score_global);
    }

    public function test_les_reponses_d_un_autre_site_ne_comptent_pas(): void
    {
        $autreSite = Site::factory()->create(['id_client' => $this->evaluation->site->id_client]);
        $point = $autreSite->pointsContact()->create(['libelle' => 'Entrée', 'code_qr' => 'autre-site']);
        ReponseClient::create(['csat' => 1, 'nps' => 0, 'ces' => 1, 'date_reponse' => '2026-10-10 10:00:00', 'id_point' => $point->id_point]);

        $this->assertSame(50, $this->calculer()['satisfaction']['CSAT']['reponses']);
    }

    public function test_un_client_sans_module_actif_ne_peut_pas_etre_evalue(): void
    {
        $site = Site::factory()->create(['id_client' => Client::factory()]);
        $evaluation = Evaluation::factory()->create([
            'id_site' => $site->id_site,
            'id_periode' => Periode::where(['mois' => 9, 'annee' => 2026])->value('id_periode'),
        ]);

        $this->expectException(DomainException::class);

        app(CalculEvaluationService::class)->calculer($evaluation);
    }

    public function test_la_commande_affiche_le_detail_du_calcul(): void
    {
        $this->artisan('cxentrix:calculer', ['evaluation' => $this->evaluation->id_evaluation])
            ->expectsOutputToContain('Octobre 2026')
            ->expectsOutputToContain('Score global : 74,81 / 100 — Conforme')
            ->assertSuccessful();

        $this->artisan('cxentrix:calculer', ['evaluation' => 999])->assertFailed();
    }
}
