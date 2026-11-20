<?php

namespace Tests\Feature\Api\V1;

use App\Enums\Role;
use App\Models\Client;
use App\Models\Evaluation;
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
 * Tableaux de bord (F05, F06) sur l'historique de démonstration : juillet à septembre clôturés,
 * octobre ouvert. Recette R5 : comparaisons mensuelles et trimestrielles justes sur 3 mois.
 */
class TableauDeBordApiTest extends TestCase
{
    use RefreshDatabase;

    private Site $site;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-11-05 10:00:00');
        $this->seed([ReferentielSeeder::class, DemoDoualairSeeder::class, DemoHistoriqueSeeder::class, DemoEvaluationSeeder::class]);
        $this->site = Site::sole();
        Sanctum::actingAs(Utilisateur::where('email', 'manager@doualair.test')->sole());
    }

    private function periode(int $mois): int
    {
        return Periode::where(['mois' => $mois, 'annee' => 2026])->value('id_periode');
    }

    public function test_r5_le_mois_de_juillet_correspond_au_calcul_manuel(): void
    {
        $reponse = $this->getJson(route('api.v1.pilotage.accueil', ['site' => $this->site, 'periode' => $this->periode(7)]))
            ->assertOk()
            ->assertJsonPath('data.periode.libelle', 'Juillet 2026')
            ->assertJsonPath('data.evaluation.provisoire', false)
            ->assertJsonPath('data.score_global', 63.54)
            ->assertJsonPath('data.statut_global.code', 'A_SURVEILLER')
            ->assertJsonPath('data.precedente', null);

        $this->assertSame(
            ['D1' => 75.18, 'D2' => 66.04, 'D3' => 74.49, 'D4' => 41.67, 'D5' => 50.0],
            collect($reponse->json('data.dimensions'))->mapWithKeys(fn (array $d): array => [$d['code'] => (float) $d['score']])->all(),
        );
    }

    public function test_l_accueil_affiche_la_derniere_evaluation_et_son_evolution(): void
    {
        $septembre = (float) Evaluation::where('id_periode', $this->periode(9))->value('score_global');

        $reponse = $this->getJson(route('api.v1.pilotage.accueil', $this->site))
            ->assertOk()
            ->assertJsonPath('data.periode.libelle', 'Octobre 2026')
            ->assertJsonPath('data.evaluation.provisoire', true)
            ->assertJsonPath('data.score_global', 74.81)
            ->assertJsonPath('data.precedente.libelle', 'Septembre 2026')
            ->assertJsonPath('data.ecart', round(74.81 - $septembre, 2))
            ->assertJsonCount(4, 'data.evolution')
            ->assertJsonCount(4, 'data.periodes')
            ->assertJsonPath('data.compteurs', ['avis_mois' => 50, 'indicateurs_suivis' => 17, 'non_conformites' => 4, 'actions_en_retard' => 1])
            ->assertJsonPath('data.points_attention.0.code', 'AV-D4-03')
            ->assertJsonPath('data.satisfaction.objectifs.CSAT', 85)
            ->assertJsonPath('data.satisfaction.resume.NPS.valeur', 30)
            ->assertJsonCount(3, 'data.satisfaction.derniers_commentaires')
            ->assertJsonPath('data.satisfaction.derniers_commentaires.0.tonalite', 'negatif')
            ->assertJsonPath('data.plan_action.total', 18)
            ->assertJsonPath('data.plan_action.en_retard', 1)
            ->assertJsonPath('data.plan_action.premiere_en_retard.description', 'Mettre en place un registre des réclamations');

        $this->assertSame(['Juil. 2026', 'Août 2026', 'Sept. 2026', 'Oct. 2026'], array_column($reponse->json('data.evolution'), 'libelle'));
    }

    public function test_r5_comparaisons_mensuelles_et_trimestrielles(): void
    {
        $reponse = $this->getJson(route('api.v1.pilotage.comparaisons', $this->site))->assertOk();

        $global = collect($reponse->json('data.mois.lignes'))->firstWhere('code', 'GLOBAL');
        [$juillet, $aout, $septembre, $octobre] = $global['valeurs'];
        $this->assertSame(63.54, (float) $juillet);
        $this->assertSame(74.81, (float) $octobre);
        $this->assertEquals(round($octobre - $septembre, 2), $global['ecart']);

        $trimestres = $reponse->json('data.trimestres');
        $this->assertSame(['T3 2026', 'T4 2026'], array_column($trimestres, 'libelle'));
        $this->assertEquals(round(($juillet + $aout + $septembre) / 3, 2), $trimestres[0]['score_global']);
        $this->assertSame(['Juil. 2026', 'Août 2026', 'Sept. 2026'], $trimestres[0]['mois_evalues']);
        $this->assertEquals(74.81, $trimestres[1]['score_global']);
        $this->assertEquals(round(74.81 - $trimestres[0]['score_global'], 2), $trimestres[1]['ecart']);

        $d5 = collect($reponse->json('data.mois.lignes'))->firstWhere('code', 'D5');
        $this->assertEquals([50, 50, 75, 60], $d5['valeurs']);
        $this->assertEquals(round((50 + 50 + 75) / 3, 2), $trimestres[0]['dimensions']['D5']);

        $reponse->assertJsonPath('data.sites.0.score_global', 74.81)
            ->assertJsonPath('data.sites.0.provisoire', true);
        $this->assertStringStartsWith('Score global : 74,8 en Oct. 2026 contre 63,5 en Juil. 2026', $reponse->json('data.lecture.0'));
    }

    public function test_detail_d_une_dimension_avec_ecarts_et_observations(): void
    {
        $this->getJson(route('api.v1.pilotage.dimension', ['site' => $this->site, 'code' => 'D1']))
            ->assertOk()
            ->assertJsonPath('data.dimension.libelle', 'Excellence opérationnelle')
            ->assertJsonPath('data.score', 83.74)
            ->assertJsonPath('data.poids', 25)
            ->assertJsonCount(5, 'data.onglets')
            ->assertJsonCount(5, 'data.indicateurs')
            ->assertJsonPath('data.indicateurs.0.code', 'AV-D1-01')
            ->assertJsonPath('data.indicateurs.0.ecart', 13.33)
            ->assertJsonPath('data.compteurs', ['indicateurs' => 5, 'conformes_ou_plus' => 4, 'non_conformes' => 1])
            ->assertJsonCount(4, 'data.evolution');

        $this->getJson(route('api.v1.pilotage.dimension', ['site' => $this->site, 'code' => 'D1', 'periode' => $this->periode(9)]))
            ->assertJsonCount(3, 'data.observations')
            ->assertJsonPath('data.observations.1.type.libelle', 'Point fort');
    }

    public function test_un_brouillon_n_apparait_pas_et_un_site_sans_evaluation_reste_lisible(): void
    {
        Evaluation::factory()->create(['id_site' => $this->site->id_site, 'id_periode' => $this->periode(11)]);

        $this->getJson(route('api.v1.pilotage.accueil', $this->site))->assertJsonPath('data.periode.libelle', 'Octobre 2026');

        $nouveau = Site::factory()->create(['id_client' => $this->site->id_client]);
        $this->getJson(route('api.v1.pilotage.accueil', $nouveau))
            ->assertOk()
            ->assertJsonPath('data.evaluation', null)
            ->assertJsonPath('data.periodes', []);
    }

    public function test_chaque_ecran_suit_les_droits_et_le_cloisonnement_client(): void
    {
        Sanctum::actingAs(Utilisateur::where('email', 'direction@doualair.test')->sole());
        $this->getJson(route('api.v1.pilotage.comparaisons', $this->site))->assertOk();

        Sanctum::actingAs(Utilisateur::where('email', 'responsable@doualair.test')->sole());
        $this->getJson(route('api.v1.pilotage.accueil', $this->site))->assertForbidden();

        Sanctum::actingAs(Utilisateur::factory()->role(Role::Manager)->create(['id_client' => Client::factory()->create()->id_client]));
        $this->getJson(route('api.v1.pilotage.accueil', $this->site))->assertForbidden();
        $this->getJson(route('api.v1.pilotage.dimension', ['site' => $this->site, 'code' => 'D9']))->assertForbidden();

        Sanctum::actingAs(Utilisateur::where('email', 'manager@doualair.test')->sole());
        $this->getJson(route('api.v1.pilotage.dimension', ['site' => $this->site, 'code' => 'D9']))
            ->assertNotFound()
            ->assertJsonPath('message', "La dimension D9 n'existe pas.");
    }
}
