<?php

namespace Tests\Feature\Api\V1;

use App\Enums\SensIndicateur;
use App\Enums\StatutEvaluation;
use App\Enums\TypeIndicateur;
use App\Models\Dimension;
use App\Models\Evaluation;
use App\Models\HistoriqueAction;
use App\Models\Indicateur;
use App\Models\Mesure;
use App\Models\Module;
use App\Models\Utilisateur;
use Database\Seeders\DemoDoualairSeeder;
use Database\Seeders\DemoEvaluationSeeder;
use Database\Seeders\ReferentielSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Saisie de la grille, calcul en direct, observations et actions correctives (UC06, étapes 3 à 6).
 */
class SaisieEvaluationApiTest extends TestCase
{
    use RefreshDatabase;

    private Evaluation $evaluation;

    private Utilisateur $consultant;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-11-05 10:00:00');
        $this->seed([ReferentielSeeder::class, DemoDoualairSeeder::class, DemoEvaluationSeeder::class]);
        $this->evaluation = Evaluation::sole();
        $this->consultant = Utilisateur::where('email', 'consultant@cxentrix237.test')->sole();
        Sanctum::actingAs($this->consultant);
    }

    private function id(string $code): int
    {
        return Indicateur::where('code', $code)->value('id_indicateur');
    }

    /**
     * @param  array<string, mixed>  $mesure
     */
    private function saisir(string $code, array $mesure): TestResponse
    {
        return $this->putJson(route('api.v1.evaluations.mesures', $this->evaluation), [
            'mesures' => [['id_indicateur' => $this->id($code), ...$mesure]],
        ]);
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function indicateurs(TestResponse $reponse): array
    {
        return collect($reponse->json('data.dimensions'))->flatMap(fn (array $dimension): array => $dimension['indicateurs'])->keyBy('code')->all();
    }

    /**
     * @return list<string>
     */
    private function codesBloquants(TestResponse $reponse): array
    {
        return array_column($reponse->json('data.controles'), 'code');
    }

    public function test_une_note_saisie_recalcule_aussitot_les_scores(): void
    {
        $reponse = $this->saisir('AV-D4-03', ['note' => 4])->assertOk();

        $ligne = $this->indicateurs($reponse)['AV-D4-03'];
        $this->assertEquals(100, $ligne['score']);
        $this->assertSame('EXCELLENCE', $ligne['statut']['code']);
        $this->assertSame($this->consultant->nomComplet(), $ligne['saisi_par']);
        $this->assertGreaterThan(50, $reponse->json('data.dimensions.3.score'));
        $this->assertGreaterThan(74.81, $reponse->json('data.score_global'));
        $this->assertNotContains('AV-D4-03', $this->codesBloquants($reponse));
    }

    public function test_une_valeur_hors_limites_est_refusee_avec_un_message(): void
    {
        $this->saisir('AV-D1-02', ['valeur' => 120])
            ->assertJsonValidationErrors(['mesures.0.valeur' => 'AV-D1-02 : la valeur doit être comprise entre 0 et 100 %.']);

        $this->saisir('AV-D3-01', ['note' => 5])
            ->assertJsonValidationErrors(['mesures.0.note' => 'AV-D3-01 : la note doit être comprise entre 0 et 4 (ou N/A).']);

        $this->saisir('AV-D3-01', ['valeur' => 3])->assertJsonValidationErrors('mesures.0.valeur');
        $this->saisir('AV-D1-02', ['note' => 3])->assertJsonValidationErrors('mesures.0.note');

        $this->assertEquals(92, Mesure::where('id_evaluation', $this->evaluation->id_evaluation)->where('id_indicateur', $this->id('AV-D1-02'))->value('valeur'));
    }

    public function test_les_indicateurs_automatiques_ne_se_saisissent_pas(): void
    {
        $this->saisir('AV-D5-01', ['valeur' => 100])
            ->assertJsonValidationErrors(['mesures.0.id_indicateur' => "AV-D5-01 est calculé automatiquement à partir du plan d'action."]);

        $this->saisir('AV-D2-01', ['valeur' => 100])
            ->assertJsonValidationErrors(['mesures.0.id_indicateur' => 'AV-D2-01 est calculé automatiquement à partir des réponses QR du mois.']);
    }

    public function test_non_applicable_exclut_l_indicateur_du_calcul(): void
    {
        $reponse = $this->saisir('AV-D1-05', ['valeur' => 45, 'non_applicable' => true])->assertOk();

        $ligne = $this->indicateurs($reponse)['AV-D1-05'];
        $this->assertTrue($ligne['non_applicable']);
        $this->assertTrue($ligne['saisi']);
        $this->assertNull($ligne['valeur']);
        $this->assertNull($ligne['score']);
        $this->assertNotContains('AV-D1-05', $this->codesBloquants($reponse));
    }

    public function test_effacer_une_saisie_la_rend_de_nouveau_obligatoire(): void
    {
        $reponse = $this->saisir('AV-D1-02', ['valeur' => null])->assertOk()
            ->assertJsonPath('data.avancement', ['saisis' => 12, 'total' => 13]);

        $this->assertContains('AV-D1-02 · indicateur non saisi (valeur, note ou N/A)', array_column($reponse->json('data.controles'), 'message'));
    }

    public function test_la_saisie_est_fermee_hors_de_l_etat_ouverte(): void
    {
        $this->evaluation->forceFill(['statut' => StatutEvaluation::EnRevue])->save();

        $this->saisir('AV-D1-02', ['valeur' => 95])
            ->assertJsonValidationErrors(['mesures' => "L'évaluation est « En revue » : la saisie n'est possible que lorsqu'elle est « Ouverte »."]);
    }

    public function test_rediger_modifier_et_supprimer_une_observation(): void
    {
        $id = $this->postJson(route('api.v1.observations.store', $this->evaluation), [
            'type_obs' => 'RECOMMANDATION',
            'texte' => 'Suivre les actions chaque semaine avec le manager du salon.',
            'id_indicateur' => $this->id('AV-D5-01'),
        ])->assertCreated()->assertJsonPath('data.indicateur.code', 'AV-D5-01')->json('data.id');

        $fiche = $this->getJson(route('api.v1.evaluations.show', $this->evaluation));
        $this->assertNotContains('AV-D5-01', $this->codesBloquants($fiche));

        $this->putJson(route('api.v1.observations.update', $id), ['type_obs' => 'CONSTAT', 'texte' => 'Constat modifié.'])
            ->assertOk()
            ->assertJsonPath('data.type.libelle', 'Constat')
            ->assertJsonPath('data.indicateur', null);

        $this->deleteJson(route('api.v1.observations.destroy', $id))->assertNoContent();
        $this->assertSame(0, $this->evaluation->observations()->count());
    }

    public function test_une_observation_ne_vise_qu_un_indicateur_du_module(): void
    {
        $horsModule = Indicateur::create([
            'code' => 'HO-D1-01',
            'libelle' => 'Délai d’enregistrement à l’hôtel',
            'type' => TypeIndicateur::Delai,
            'sens' => SensIndicateur::Inverse,
            'unite' => 'min',
            'objectif' => 5,
            'seuil' => 55,
            'poids' => 1,
            'ordre' => 1,
            'id_module' => Module::where('code_module', '!=', 'AVIATION')->value('id_module'),
            'id_dimension' => Dimension::where('code_dimension', 'D1')->value('id_dimension'),
        ])->id_indicateur;

        $this->postJson(route('api.v1.observations.store', $this->evaluation), ['type_obs' => 'CONSTAT', 'texte' => 'Test', 'id_indicateur' => $horsModule])
            ->assertJsonValidationErrors(['id_indicateur' => "Cet indicateur ne fait pas partie de la grille de l'évaluation."]);
    }

    public function test_creer_une_action_corrective_depuis_une_non_conformite(): void
    {
        $responsable = Utilisateur::where('email', 'responsable@doualair.test')->sole();

        $this->postJson(route('api.v1.actions.store', $this->evaluation), [
            'description' => 'Renforcer le réapprovisionnement des espaces',
            'priorite' => 'HAUTE',
            'echeance' => '2026-12-05',
            'id_responsable' => $responsable->id_utilisateur,
            'id_indicateur' => $this->id('AV-D1-05'),
        ])->assertCreated()
            ->assertJsonPath('data.statut.code', 'A_FAIRE')
            ->assertJsonPath('data.responsable.nom_complet', $responsable->nomComplet());

        $this->assertSame(1, HistoriqueAction::where('nouveau_statut', 'A_FAIRE')->where('id_utilisateur', $this->consultant->id_utilisateur)->count());
        $this->assertNotContains('AV-D1-05', $this->codesBloquants($this->getJson(route('api.v1.evaluations.show', $this->evaluation))));
    }

    public function test_l_action_exige_un_responsable_du_client_et_une_echeance_future(): void
    {
        $autreClient = Utilisateur::factory()->create();

        $this->postJson(route('api.v1.actions.store', $this->evaluation), [
            'description' => 'Action',
            'priorite' => 'BASSE',
            'echeance' => '2026-11-01',
            'id_responsable' => $autreClient->id_utilisateur,
        ])->assertJsonValidationErrors([
            'id_responsable' => 'Le responsable doit être un utilisateur actif du client.',
            'echeance' => 'L’échéance ne peut pas être dans le passé.',
        ]);
    }
}
