<?php

namespace Tests\Feature\Api\V1\Admin;

use App\Enums\Role;
use App\Models\Dimension;
use App\Models\Indicateur;
use App\Models\Module;
use App\Models\Utilisateur;
use Database\Seeders\ReferentielSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ReferentielAdminApiTest extends TestCase
{
    use RefreshDatabase;

    private Module $aviation;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(ReferentielSeeder::class);
        $this->aviation = Module::where('code_module', 'AVIATION')->firstOrFail();
        Sanctum::actingAs(Utilisateur::factory()->rta(Role::SuperAdmin)->create());
    }

    private function indicateur(array $surcharge = []): array
    {
        return [
            'code' => 'av-d1-06',
            'libelle' => 'Temps d\'attente au contrôle',
            'id_dimension' => Dimension::where('code_dimension', 'D1')->value('id_dimension'),
            'type' => 'DELAI',
            'sens' => 'INVERSE',
            'unite' => 'min',
            'objectif' => 5,
            'seuil' => 60,
            'poids' => 2,
            'source' => 'Observation',
            ...$surcharge,
        ];
    }

    public function test_le_consultant_n_administre_pas_le_referentiel(): void
    {
        Sanctum::actingAs(Utilisateur::factory()->rta(Role::Consultant)->create());

        $this->getJson(route('api.v1.modules.index'))->assertForbidden();
        $this->postJson(route('api.v1.indicateurs.store', $this->aviation), $this->indicateur())->assertForbidden();
    }

    public function test_lister_les_modules_avec_ponderations_dimensions_et_seuils(): void
    {
        $this->getJson(route('api.v1.modules.index'))
            ->assertOk()
            ->assertJsonCount(5, 'data')
            ->assertJsonCount(5, 'dimensions')
            ->assertJsonPath('seuils.seuil_excellence', 85)
            ->assertJsonPath('data.2.code', 'AVIATION')
            ->assertJsonPath('data.2.indicateurs_count', 17)
            ->assertJsonPath('data.2.ponderations.0.code_dimension', 'D1')
            ->assertJsonPath('data.2.ponderations.0.poids', 25);
    }

    public function test_modifier_les_ponderations_d_un_module(): void
    {
        $this->putJson(route('api.v1.modules.ponderations', $this->aviation), [
            'ponderations' => ['D1' => 30, 'D2' => 30, 'D3' => 15, 'D4' => 15, 'D5' => 10],
        ])->assertOk()->assertJsonPath('data.ponderations.0.poids', 30);

        $this->assertEquals(100, $this->aviation->ponderations()->sum('poids'));
        $this->assertEquals(25, Module::where('code_module', 'BANKING')->first()->ponderations()->whereHas('dimension', fn ($q) => $q->where('code_dimension', 'D1'))->value('poids'));
    }

    public function test_les_ponderations_doivent_totaliser_100_et_couvrir_les_5_dimensions(): void
    {
        $this->putJson(route('api.v1.modules.ponderations', $this->aviation), [
            'ponderations' => ['D1' => 30, 'D2' => 30, 'D3' => 20, 'D4' => 20, 'D5' => 10],
        ])->assertJsonValidationErrors(['ponderations' => 'La somme des pondérations doit faire 100 % (actuellement 110 %).']);

        $this->putJson(route('api.v1.modules.ponderations', $this->aviation), [
            'ponderations' => ['D1' => 50, 'D2' => 50],
        ])->assertJsonValidationErrors('ponderations');

        $this->assertEquals(25, $this->aviation->ponderations()->whereHas('dimension', fn ($q) => $q->where('code_dimension', 'D1'))->value('poids'));
    }

    public function test_ajouter_un_indicateur_en_fin_de_liste(): void
    {
        $this->postJson(route('api.v1.indicateurs.store', $this->aviation), $this->indicateur())
            ->assertCreated()
            ->assertJsonPath('data.code', 'AV-D1-06')
            ->assertJsonPath('data.ordre', 18)
            ->assertJsonPath('data.actif', true)
            ->assertJsonPath('data.dimension.code', 'D1');
    }

    public function test_le_code_est_unique_dans_le_module_et_l_objectif_obligatoire_hors_note(): void
    {
        $this->postJson(route('api.v1.indicateurs.store', $this->aviation), $this->indicateur(['code' => 'AV-D1-01', 'objectif' => null]))
            ->assertJsonValidationErrors(['code', 'objectif']);

        $this->postJson(route('api.v1.indicateurs.store', $this->aviation), $this->indicateur(['code' => 'AV-D3-09', 'type' => 'NOTE_0_4', 'sens' => 'NORMAL', 'objectif' => null]))
            ->assertCreated();
    }

    public function test_une_question_qr_ne_peut_alimenter_qu_un_indicateur_satisfaction_actif_par_module(): void
    {
        $this->postJson(route('api.v1.indicateurs.store', $this->aviation), $this->indicateur(['cle_satisfaction' => 'CSAT']))
            ->assertJsonValidationErrors(['cle_satisfaction' => 'Seul un indicateur de type « Satisfaction »']);

        $this->postJson(route('api.v1.indicateurs.store', $this->aviation), $this->indicateur(['type' => 'SATISFACTION', 'sens' => 'NORMAL', 'cle_satisfaction' => 'CSAT']))
            ->assertJsonValidationErrors(['cle_satisfaction' => 'utilise déjà le CSAT']);
    }

    public function test_modifier_l_objectif_le_seuil_ou_desactiver_un_indicateur(): void
    {
        $indicateur = Indicateur::with('dimension')->where('code', 'AV-D1-02')->firstOrFail();

        $this->putJson(route('api.v1.indicateurs.update', $indicateur), [
            ...$this->indicateur(),
            'code' => 'AV-D1-02',
            'type' => 'TAUX',
            'sens' => 'NORMAL',
            'objectif' => 97,
            'seuil' => 65,
            'actif' => false,
        ])->assertOk()->assertJsonPath('data.objectif', 97)->assertJsonPath('data.seuil', 65)->assertJsonPath('data.actif', false);

        $this->getJson(route('api.v1.indicateurs.index', $this->aviation))->assertOk()->assertJsonCount(17, 'data');
    }
}
