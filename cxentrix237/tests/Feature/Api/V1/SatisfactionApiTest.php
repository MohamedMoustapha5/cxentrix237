<?php

namespace Tests\Feature\Api\V1;

use App\Models\Periode;
use App\Models\Site;
use App\Models\Utilisateur;
use Database\Seeders\DemoDoualairSeeder;
use Database\Seeders\DemoEvaluationSeeder;
use Database\Seeders\DemoHistoriqueSeeder;
use Database\Seeders\ReferentielSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Écran « Satisfaction client » (CDC §8.2, écran 3) : CSAT, NPS, CES, répartitions, points de contact,
 * commentaires et évolution sur 6 mois.
 */
class SatisfactionApiTest extends TestCase
{
    use RefreshDatabase;

    private Site $site;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-11-05 10:00:00');
        $this->seed([ReferentielSeeder::class, DemoDoualairSeeder::class, DemoHistoriqueSeeder::class, DemoEvaluationSeeder::class]);
        $this->site = Site::sole();
        Sanctum::actingAs(Utilisateur::where('email', 'direction@doualair.test')->sole());
    }

    public function test_satisfaction_du_mois_avec_repartitions_et_commentaires(): void
    {
        $reponse = $this->getJson(route('api.v1.pilotage.satisfaction', $this->site))
            ->assertOk()
            ->assertJsonPath('data.periode.libelle', 'Octobre 2026')
            ->assertJsonPath('data.resume.CSAT.valeur', 70)
            ->assertJsonPath('data.resume.CSAT.reponses', 50)
            ->assertJsonPath('data.repartition_nps', ['promoteurs' => 25, 'passifs' => 15, 'detracteurs' => 10])
            ->assertJsonPath('data.repartition_csat', ['1' => 2, '2' => 5, '3' => 8, '4' => 15, '5' => 20])
            ->assertJsonPath('data.tonalites', ['positif' => 2, 'neutre' => 1, 'negatif' => 1])
            ->assertJsonCount(4, 'data.commentaires')
            ->assertJsonPath('data.objectifs.NPS', 40);

        $this->assertSame(50, array_sum(array_map(fn (array $point): int => $point['CSAT']['reponses'], $reponse->json('data.par_point'))));
    }

    public function test_evolution_sur_six_mois_calculee_sur_les_reponses(): void
    {
        $reponse = $this->getJson(route('api.v1.pilotage.satisfaction', $this->site))->assertOk();

        $evolution = $reponse->json('data.evolution');
        $this->assertSame(['Mai 2026', 'Juin 2026', 'Juil. 2026', 'Août 2026', 'Sept. 2026', 'Oct. 2026'], array_column($evolution, 'libelle'));
        $this->assertNull($evolution[0]['CSAT']);
        $this->assertEquals([60, 10, 60, 40], [$evolution[2]['CSAT'], $evolution[2]['NPS'], $evolution[2]['CES'], $evolution[2]['reponses']]);
        $this->assertEquals(70, $evolution[5]['CSAT']);
    }

    public function test_un_mois_choisi_sans_commentaire_ecarte(): void
    {
        $juillet = Periode::where(['mois' => 7, 'annee' => 2026])->value('id_periode');

        $this->getJson(route('api.v1.pilotage.satisfaction', ['site' => $this->site, 'periode' => $juillet]))
            ->assertOk()
            ->assertJsonPath('data.periode.libelle', 'Juillet 2026')
            ->assertJsonPath('data.resume.NPS.valeur', 10)
            ->assertJsonPath('data.tonalites', ['positif' => 1, 'neutre' => 1, 'negatif' => 1]);
    }
}
