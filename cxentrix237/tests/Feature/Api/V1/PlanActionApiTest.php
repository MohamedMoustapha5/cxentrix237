<?php

namespace Tests\Feature\Api\V1;

use App\Enums\Role;
use App\Enums\StatutAction;
use App\Models\ActionCorrective;
use App\Models\Client;
use App\Models\Dimension;
use App\Models\Evaluation;
use App\Models\HistoriqueAction;
use App\Models\Indicateur;
use App\Models\ScoreDimension;
use App\Models\Utilisateur;
use Database\Seeders\DemoDoualairSeeder;
use Database\Seeders\DemoEvaluationSeeder;
use Database\Seeders\DemoHistoriqueActionsSeeder;
use Database\Seeders\ReferentielSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Plan d'action (UC10, CDC §7.5) sur les 7 actions de démonstration d'octobre 2026.
 * Recette R6 : créer, suivre et clôturer une action de bout en bout.
 */
class PlanActionApiTest extends TestCase
{
    use RefreshDatabase;

    private Evaluation $evaluation;

    private Utilisateur $manager;

    private Utilisateur $responsable;

    private Utilisateur $consultant;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-11-05 10:00:00');
        $this->seed([ReferentielSeeder::class, DemoDoualairSeeder::class, DemoEvaluationSeeder::class]);
        $this->evaluation = Evaluation::sole();
        $this->manager = Utilisateur::where('email', 'manager@doualair.test')->sole();
        $this->responsable = Utilisateur::where('email', 'responsable@doualair.test')->sole();
        $this->consultant = Utilisateur::where('email', 'consultant@cxentrix237.test')->sole();
    }

    private function action(string $description): ActionCorrective
    {
        return ActionCorrective::where('description', $description)->sole();
    }

    private function changer(ActionCorrective $action, Utilisateur $utilisateur, string $transition, array $donnees = []): TestResponse
    {
        Sanctum::actingAs($utilisateur);

        return $this->postJson(route('api.v1.plan-action.statut', $action), ['transition' => $transition, ...$donnees]);
    }

    private function scoreD5(): float
    {
        return (float) ScoreDimension::where('id_evaluation', $this->evaluation->id_evaluation)
            ->where('id_dimension', Dimension::where('code_dimension', 'D5')->value('id_dimension'))
            ->value('score');
    }

    public function test_r6_creer_suivre_et_cloturer_une_action(): void
    {
        Sanctum::actingAs($this->manager);
        $action = ActionCorrective::find($this->postJson(route('api.v1.plan-action.store'), [
            'id_evaluation' => $this->evaluation->id_evaluation,
            'id_indicateur' => Indicateur::where('code', 'AV-D1-05')->value('id_indicateur'),
            'description' => 'Réapprovisionner les espaces toutes les 30 minutes',
            'priorite' => 'HAUTE',
            'echeance' => '2026-11-20',
            'id_responsable' => $this->responsable->id_utilisateur,
        ])->assertCreated()
            ->assertJsonPath('data.statut.code', 'A_FAIRE')
            ->assertJsonPath('data.indicateur.code', 'AV-D1-05')
            ->assertJsonPath('data.transitions.0.code', 'demarrer')
            ->assertJsonCount(1, 'data.transitions')
            ->json('data.id'));

        $this->changer($action, $this->responsable, 'demarrer')->assertOk()->assertJsonPath('data.statut.code', 'EN_COURS');

        $this->changer($action, $this->responsable, 'realiser')
            ->assertJsonValidationErrors(['commentaire' => 'Renseignez : Preuve de réalisation (ce qui a été fait, photo ou document disponible…).']);
        $this->changer($action, $this->responsable, 'realiser', ['commentaire' => 'Planning de réapprovisionnement affiché, photos envoyées au manager.'])
            ->assertOk()
            ->assertJsonPath('data.statut.code', 'REALISEE')
            ->assertJsonPath('data.transitions', []);

        $this->changer($action, $this->responsable, 'verifier')
            ->assertForbidden()
            ->assertJsonPath('message', 'Seul un consultant RTA peut vérifier, refuser ou annuler une action.');

        $this->changer($action, $this->consultant, 'verifier')
            ->assertOk()
            ->assertJsonPath('data.statut.code', 'VERIFIEE')
            ->assertJsonPath('data.date_cloture', '2026-11-05')
            ->assertJsonPath('data.modifiable', false)
            ->assertJsonCount(4, 'data.historique')
            ->assertJsonPath('data.historique.0.nouveau_statut', 'Vérifiée')
            ->assertJsonPath('data.historique.0.auteur', $this->consultant->nomComplet())
            ->assertJsonPath('data.historique.1.commentaire', 'Planning de réapprovisionnement affiché, photos envoyées au manager.')
            ->assertJsonPath('data.historique.3.ancien_statut', null);
    }

    public function test_controle_negatif_puis_annulation_motivee(): void
    {
        $action = $this->action('Réduire le délai de prise en charge à 2 minutes');
        $this->changer($action, $this->responsable, 'demarrer')->assertOk();
        $this->changer($action, $this->responsable, 'realiser', ['commentaire' => 'Second agent ajouté.'])->assertOk();

        $this->changer($action, $this->consultant, 'refuser', ['commentaire' => 'Le délai mesuré reste à 3 minutes.'])
            ->assertOk()
            ->assertJsonPath('data.statut.code', 'EN_COURS')
            ->assertJsonPath('data.historique.0.commentaire', 'Le délai mesuré reste à 3 minutes.');

        $this->changer($action, $this->manager, 'annuler', ['commentaire' => 'Hors budget'])->assertForbidden();
        $this->changer($action, $this->consultant, 'annuler', ['commentaire' => 'Remplacée par une borne de pré-enregistrement.'])
            ->assertOk()
            ->assertJsonPath('data.statut.code', 'ANNULEE')
            ->assertJsonPath('data.motif', 'Remplacée par une borne de pré-enregistrement.');

        $this->changer($action, $this->consultant, 'demarrer')
            ->assertConflict()
            ->assertJsonPath('message', 'Une action « Annulée » ne peut pas passer « En cours ».');
    }

    public function test_passage_automatique_en_retard_puis_nouvelle_echeance(): void
    {
        $action = $this->action('Réduire le délai de prise en charge à 2 minutes');

        $this->travelTo('2026-12-02 00:30:00');
        $this->artisan('cxentrix:actions-en-retard')->expectsOutputToContain('1 action(s)')->assertSuccessful();

        $this->assertSame(StatutAction::EnRetard, $action->fresh()->statut);
        $this->assertNull($action->historique()->latest('id_historique')->value('id_utilisateur'));

        $this->changer($action, $this->responsable, 'replanifier', ['echeance' => '2026-11-30'])
            ->assertJsonValidationErrors(['echeance' => 'La nouvelle échéance ne peut pas être dans le passé.']);
        $this->changer($action, $this->responsable, 'replanifier', ['echeance' => '2026-12-15', 'commentaire' => 'Recrutement en cours.'])
            ->assertOk()
            ->assertJsonPath('data.statut.code', 'EN_COURS')
            ->assertJsonPath('data.echeance', '2026-12-15')
            ->assertJsonPath('data.historique.0.commentaire', 'Nouvelle échéance : 15/12/2026 (au lieu du 30/11/2026). Recrutement en cours.');
    }

    public function test_annuler_une_action_echue_met_a_jour_d5_de_l_evaluation_ouverte(): void
    {
        $this->assertSame(60.0, $this->scoreD5());

        $this->changer($this->action('Mettre en place un registre des réclamations'), $this->consultant, 'annuler', ['commentaire' => 'Doublon avec une action du siège.'])
            ->assertOk();

        $this->assertSame(75.0, $this->scoreD5(), '3 actions dans les délais sur 4 échues.');
    }

    public function test_liste_filtrable_avec_avancement(): void
    {
        Sanctum::actingAs($this->manager);
        $route = fn (array $filtres = []): string => route('api.v1.plan-action.index', ['client' => $this->evaluation->site->id_client, ...$filtres]);

        $this->getJson($route())
            ->assertOk()
            ->assertJsonCount(7, 'data')
            ->assertJsonPath('data.0.description', 'Mettre en place un registre des réclamations')
            ->assertJsonPath('data.0.en_retard', true)
            ->assertJsonPath('avancement.total', 6)
            ->assertJsonPath('avancement.en_retard', 1)
            ->assertJsonPath('avancement.taux_verifiees', 66.7)
            ->assertJsonCount(1, 'evaluations')
            ->assertJsonCount(17, 'indicateurs');

        $this->getJson($route(['statut' => 'EN_RETARD']))->assertJsonCount(1, 'data');
        $this->getJson($route(['statut' => 'ouvertes']))->assertJsonCount(2, 'data');
        $this->getJson($route(['echeance' => '30_jours']))->assertJsonCount(1, 'data')->assertJsonPath('data.0.echeance', '2026-11-30');
        $this->getJson($route(['echeance' => 'depassee']))->assertJsonCount(1, 'data');
    }

    public function test_un_responsable_ne_voit_que_ses_actions_et_ne_cree_pas(): void
    {
        $autre = Utilisateur::factory()->role(Role::ResponsableAction)->create(['id_client' => $this->evaluation->site->id_client]);
        $sienne = ActionCorrective::create([
            'description' => 'Action confiée à un autre responsable', 'priorite' => 'BASSE', 'echeance' => '2026-12-01',
            'id_evaluation' => $this->evaluation->id_evaluation, 'id_responsable' => $autre->id_utilisateur,
        ]);

        Sanctum::actingAs($autre);
        $this->getJson(route('api.v1.plan-action.index', $this->evaluation->site->id_client))->assertJsonCount(1, 'data');
        $this->getJson(route('api.v1.plan-action.show', $this->action('Mettre en place un registre des réclamations')))->assertForbidden();
        $this->getJson(route('api.v1.plan-action.show', $sienne))->assertOk()->assertJsonPath('data.modifiable', false);
        $this->postJson(route('api.v1.plan-action.store'), ['id_evaluation' => $this->evaluation->id_evaluation])->assertForbidden();
    }

    public function test_l_historique_de_demonstration_est_complet_et_sans_doublon(): void
    {
        $this->seed(DemoHistoriqueActionsSeeder::class);
        $this->seed(DemoHistoriqueActionsSeeder::class);

        $this->assertSame(0, ActionCorrective::whereDoesntHave('historique')->count());
        $this->assertSame(4 * 4 + 2 + 2 + 1, HistoriqueAction::count());

        Sanctum::actingAs($this->consultant);
        $this->getJson(route('api.v1.plan-action.show', $this->action('Mettre en place un registre des réclamations')))
            ->assertJsonPath('data.historique.0.nouveau_statut', 'En retard')
            ->assertJsonPath('data.historique.0.auteur', 'Système (automatique)');
    }

    public function test_droits_et_cloisonnement(): void
    {
        Sanctum::actingAs(Utilisateur::where('email', 'direction@doualair.test')->sole());
        $this->getJson(route('api.v1.plan-action.index', $this->evaluation->site->id_client))->assertForbidden();

        Sanctum::actingAs(Utilisateur::factory()->role(Role::Manager)->create(['id_client' => Client::factory()->create()->id_client]));
        $this->getJson(route('api.v1.plan-action.index', $this->evaluation->site->id_client))->assertForbidden();
        $this->getJson(route('api.v1.plan-action.show', $this->action('Mettre en place un registre des réclamations')))->assertForbidden();
    }

    public function test_creation_et_modification_validees_et_tracees(): void
    {
        Sanctum::actingAs($this->manager);

        $this->postJson(route('api.v1.plan-action.store'), [
            'id_evaluation' => Evaluation::factory()->create(['id_site' => $this->evaluation->id_site])->id_evaluation,
            'description' => 'Action', 'priorite' => 'BASSE', 'echeance' => '2026-11-01',
            'id_responsable' => Utilisateur::factory()->create()->id_utilisateur,
        ])->assertJsonValidationErrors(['id_evaluation' => 'Choisissez une évaluation publiée (ouverte, en revue ou clôturée).']);

        $this->postJson(route('api.v1.plan-action.store'), [
            'id_evaluation' => $this->evaluation->id_evaluation,
            'description' => 'Action', 'priorite' => 'BASSE', 'echeance' => '2026-11-01',
            'id_responsable' => Utilisateur::factory()->create()->id_utilisateur,
        ])->assertJsonValidationErrors([
            'echeance' => 'L’échéance ne peut pas être dans le passé.',
            'id_responsable' => 'Le responsable doit être un utilisateur actif du client.',
        ]);

        $action = $this->action('Réduire le délai de prise en charge à 2 minutes');
        $this->putJson(route('api.v1.plan-action.update', $action), [
            'description' => $action->description, 'priorite' => 'MOYENNE', 'echeance' => '2026-12-10',
            'id_responsable' => $this->responsable->id_utilisateur,
        ])->assertOk()
            ->assertJsonPath('data.priorite.code', 'MOYENNE')
            ->assertJsonPath('data.historique.0.commentaire', 'Modification : priorité Haute → Moyenne ; échéance 30/11/2026 → 10/12/2026.');

        $this->putJson(route('api.v1.plan-action.update', $this->action('Remplacer les prises électriques défectueuses')), [
            'description' => 'x', 'priorite' => 'BASSE', 'echeance' => '2026-12-10', 'id_responsable' => $this->responsable->id_utilisateur,
        ])->assertConflict();
    }
}
