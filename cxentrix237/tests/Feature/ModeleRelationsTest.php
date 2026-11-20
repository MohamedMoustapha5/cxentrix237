<?php

namespace Tests\Feature;

use App\Enums\Statut;
use App\Enums\StatutEvaluation;
use App\Models\ActionCorrective;
use App\Models\Evaluation;
use App\Models\Indicateur;
use App\Models\ReponseClient;
use App\Models\Utilisateur;
use Database\Seeders\ReferentielSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ModeleRelationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_une_evaluation_relie_site_client_periode_et_auteur(): void
    {
        $evaluation = Evaluation::factory()->create()->load(['site.client', 'periode', 'auteur']);

        $this->assertSame(StatutEvaluation::Brouillon, $evaluation->statut);
        $this->assertNotNull($evaluation->site->client);
        $this->assertNotNull($evaluation->periode);
        $this->assertNull($evaluation->auteur->id_client);
    }

    public function test_une_mesure_rattache_un_indicateur_a_une_evaluation(): void
    {
        $this->seed(ReferentielSeeder::class);
        $evaluation = Evaluation::factory()->create();
        $indicateur = Indicateur::where('code', 'AV-D3-01')->firstOrFail();

        $evaluation->indicateurs()->attach($indicateur->id_indicateur, [
            'note' => 3,
            'score' => 75,
            'statut' => Statut::Conforme->value,
            'date_saisie' => now(),
            'id_saisi_par' => $evaluation->id_utilisateur,
        ]);

        $mesure = $evaluation->mesures()->with(['indicateur', 'saisiPar'])->sole();

        $this->assertSame('AV-D3-01', $mesure->indicateur->code);
        $this->assertSame(Statut::Conforme, $mesure->statut);
        $this->assertEquals(75, $mesure->score);
        $this->assertSame($evaluation->id_utilisateur, $mesure->saisiPar->id_utilisateur);
    }

    public function test_une_action_corrective_a_un_responsable_et_un_historique(): void
    {
        $evaluation = Evaluation::factory()->create();
        $responsable = Utilisateur::factory()->create();

        $action = ActionCorrective::create([
            'description' => 'Renforcer le réapprovisionnement du buffet',
            'priorite' => 'HAUTE',
            'echeance' => now()->addWeeks(2),
            'id_evaluation' => $evaluation->id_evaluation,
            'id_responsable' => $responsable->id_utilisateur,
        ]);
        $action->historique()->create(['nouveau_statut' => 'A_FAIRE', 'date_modif' => now()]);

        $action->load(['responsable', 'historique']);

        $this->assertSame('A_FAIRE', $action->statut->value);
        $this->assertSame($responsable->id_utilisateur, $action->responsable->id_utilisateur);
        $this->assertCount(1, $action->historique);
        $this->assertCount(1, $responsable->actionsCorrectives);
    }

    public function test_les_reponses_ecartees_sont_exclues_des_reponses_retenues(): void
    {
        $evaluation = Evaluation::factory()->create();
        $point = $evaluation->site->pointsContact()->create(['libelle' => 'Entrée', 'code_qr' => 'test-entree']);

        ReponseClient::create(['csat' => 5, 'nps' => 10, 'ces' => 7, 'date_reponse' => now(), 'id_point' => $point->id_point]);
        $abusive = ReponseClient::create(['csat' => 1, 'nps' => 0, 'ces' => 1, 'date_reponse' => now(), 'id_point' => $point->id_point]);
        $abusive->forceFill(['ecartee' => true, 'motif_ecart' => 'Doublon rapproché', 'date_ecart' => now()])->save();

        $this->assertSame(2, $point->reponses()->count());
        $this->assertSame(1, $point->reponses()->retenues()->count());
    }
}
