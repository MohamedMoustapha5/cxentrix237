<?php

namespace Tests\Feature\Api\V1;

use App\Enums\StatutEvaluation;
use App\Models\Client;
use App\Models\Evaluation;
use App\Models\Mesure;
use App\Models\Periode;
use App\Models\PointContact;
use App\Models\ReponseClient;
use App\Models\Utilisateur;
use Database\Seeders\DemoDoualairSeeder;
use Database\Seeders\ReferentielSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * Questionnaire QR public (UC04) : affichage, réponse, consentement, anti-doublon et recalcul (F10, F11).
 */
class QuestionnaireApiTest extends TestCase
{
    use RefreshDatabase;

    private PointContact $entree;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-11-05 10:00:00');
        $this->seed([ReferentielSeeder::class, DemoDoualairSeeder::class]);
        $this->entree = PointContact::where('code_qr', 'doualair-entree')->sole();
    }

    /**
     * @param  array<string, mixed>  $surcharge
     */
    private function repondre(string $code = 'doualair-entree', array $surcharge = []): TestResponse
    {
        return $this->postJson(route('api.v1.questionnaires.reponses', $code), [
            'csat' => 5,
            'nps' => 9,
            'ces' => 6,
            'appareil' => 'appareil-1',
            ...$surcharge,
        ]);
    }

    public function test_le_questionnaire_presente_le_client_et_le_site(): void
    {
        $this->getJson(route('api.v1.questionnaires.show', 'doualair-entree'))
            ->assertOk()
            ->assertJsonPath('data.point', $this->entree->libelle)
            ->assertJsonPath('data.site.nom_site', 'Salon VIP DOUALAIR')
            ->assertJsonPath('data.client.raison_sociale', 'DOUALAIR SA');
    }

    public function test_un_questionnaire_inactif_ou_inconnu_est_indisponible(): void
    {
        $message = 'Ce questionnaire n’est pas disponible pour le moment. Merci de votre intérêt.';

        $this->getJson(route('api.v1.questionnaires.show', 'inconnu'))->assertNotFound()->assertJsonPath('message', $message);

        $this->entree->update(['actif' => false]);
        $this->getJson(route('api.v1.questionnaires.show', 'doualair-entree'))->assertNotFound()->assertJsonPath('message', $message);
        $this->repondre()->assertNotFound();

        Client::query()->update(['actif' => false]);
        $this->getJson(route('api.v1.questionnaires.show', 'doualair-restauration'))->assertNotFound();

        $this->assertSame(0, ReponseClient::count());
    }

    public function test_une_reponse_anonyme_est_enregistree_horodatee(): void
    {
        $this->repondre(surcharge: ['commentaire' => '  Accueil chaleureux.  ', 'contact' => 'ignore@exemple.test'])
            ->assertCreated()
            ->assertJsonPath('enregistree', true);

        $reponse = ReponseClient::sole();
        $this->assertSame([5, 9, 6], [$reponse->csat, $reponse->nps, $reponse->ces]);
        $this->assertSame('Accueil chaleureux.', $reponse->commentaire);
        $this->assertFalse($reponse->consentement);
        $this->assertNull($reponse->contact, 'Sans consentement, aucune coordonnée n’est conservée.');
        $this->assertSame('2026-11-05 10:00:00', $reponse->date_reponse->toDateTimeString());
        $this->assertSame(64, strlen($reponse->empreinte_appareil));
        $this->assertStringNotContainsString('appareil-1', $reponse->empreinte_appareil);
        $this->assertTrue($reponse->pointContact->is($this->entree));
    }

    public function test_les_coordonnees_exigent_et_suivent_le_consentement(): void
    {
        $this->repondre(surcharge: ['consentement' => true])
            ->assertJsonValidationErrors(['contact' => 'Indiquez un téléphone ou un e-mail pour être recontacté(e).']);

        $this->repondre(surcharge: ['consentement' => true, 'contact' => '+237 699 00 00 00'])->assertCreated();

        $this->assertSame('+237 699 00 00 00', ReponseClient::sole()->contact);
    }

    public function test_les_notes_hors_echelle_ou_manquantes_sont_refusees(): void
    {
        $this->repondre(surcharge: ['csat' => 6, 'nps' => 11, 'ces' => null])
            ->assertJsonValidationErrors([
                'csat' => 'La réponse à la question 1 doit être comprise entre 1 et 5.',
                'nps' => 'La note de la question 2 doit être comprise entre 0 et 10.',
                'ces' => 'Choisissez une note à la question 3.',
            ]);
    }

    public function test_le_meme_appareil_ne_repond_qu_une_fois_par_site_en_dix_minutes(): void
    {
        $this->repondre()->assertCreated();

        $this->travel(5)->minutes();
        $this->repondre('doualair-restauration')
            ->assertOk()
            ->assertJsonPath('enregistree', false)
            ->assertJsonPath('message', 'Vous avez déjà répondu il y a quelques minutes : votre premier avis est conservé. Merci !');

        $this->repondre(surcharge: ['appareil' => 'appareil-2'])->assertCreated();

        $this->travel(6)->minutes();
        $this->repondre()->assertCreated();

        $this->assertSame(3, ReponseClient::count());
    }

    public function test_sans_identifiant_d_appareil_le_reseau_et_le_navigateur_servent_d_empreinte(): void
    {
        $this->repondre(surcharge: ['appareil' => null])->assertCreated();
        $this->repondre(surcharge: ['appareil' => null])->assertOk()->assertJsonPath('enregistree', false);
    }

    public function test_une_reponse_met_a_jour_l_evaluation_ouverte_du_mois(): void
    {
        $evaluation = Evaluation::create([
            'statut' => StatutEvaluation::Ouverte,
            'id_site' => $this->entree->id_site,
            'id_periode' => Periode::where(['mois' => 11, 'annee' => 2026])->value('id_periode'),
            'id_utilisateur' => Utilisateur::where('email', 'consultant@cxentrix237.test')->value('id_utilisateur'),
        ]);

        $this->repondre(surcharge: ['csat' => 2, 'nps' => 10, 'ces' => 7])->assertCreated();

        $csat = Mesure::where('id_evaluation', $evaluation->id_evaluation)
            ->whereHas('indicateur', fn ($requete) => $requete->where('code', 'AV-D2-01'))
            ->sole();
        $this->assertEquals(0, $csat->valeur);
        $this->assertNotNull($evaluation->fresh()->score_global);
    }

    public function test_image_du_qr_code_en_svg_et_en_png_telechargeable(): void
    {
        config(['cxentrix.questionnaire.url_publique' => 'http://192.168.1.10:5173']);

        $svg = $this->get(route('api.v1.questionnaires.qr', 'doualair-entree'))->assertOk();
        $this->assertStringStartsWith('image/svg+xml', $svg->headers->get('Content-Type'));
        $this->assertStringContainsString('<svg', $svg->getContent());

        $png = $this->get(route('api.v1.questionnaires.qr', ['code' => 'doualair-entree', 'format' => 'png', 'telechargement' => 1]))->assertOk();
        $this->assertSame('image/png', $png->headers->get('Content-Type'));
        $this->assertStringStartsWith("\x89PNG", $png->getContent());
        $this->assertStringContainsString('attachment; filename="qr-salon-vip-doualair-', $png->headers->get('Content-Disposition'));

        $this->assertSame('http://192.168.1.10:5173/q/doualair-entree', $this->entree->urlQuestionnaire());
        $this->getJson(route('api.v1.questionnaires.qr', 'inconnu'))->assertNotFound();
    }

    public function test_le_questionnaire_limite_les_envois_automatises(): void
    {
        foreach (range(1, 30) as $i) {
            $this->repondre(surcharge: ['appareil' => "appareil-{$i}"])->assertCreated();
        }

        $this->repondre(surcharge: ['appareil' => 'appareil-31'])->assertTooManyRequests();
    }
}
