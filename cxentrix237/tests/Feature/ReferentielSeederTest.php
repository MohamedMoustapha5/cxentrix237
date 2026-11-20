<?php

namespace Tests\Feature;

use App\Enums\CleSatisfaction;
use App\Enums\SensIndicateur;
use App\Models\Dimension;
use App\Models\Indicateur;
use App\Models\Module;
use App\Models\Periode;
use Database\Seeders\ReferentielSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReferentielSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(ReferentielSeeder::class);
    }

    public function test_les_cinq_dimensions_ont_les_poids_du_cahier_des_charges(): void
    {
        $poids = Dimension::orderBy('code_dimension')->pluck('poids_defaut', 'code_dimension')
            ->map(fn (string $poids): float => (float) $poids)
            ->all();

        $this->assertSame(['D1' => 25.0, 'D2' => 25.0, 'D3' => 20.0, 'D4' => 20.0, 'D5' => 10.0], $poids);
    }

    public function test_chaque_module_a_des_ponderations_qui_totalisent_100(): void
    {
        $modules = Module::with('ponderations')->get();

        $this->assertSame(
            ['AVIATION', 'BANKING', 'HOSPITALITY', 'MOBILITY', 'RESTAURANT'],
            $modules->pluck('code_module')->sort()->values()->all(),
        );

        foreach ($modules as $module) {
            $this->assertCount(5, $module->ponderations, $module->code_module);
            $this->assertEquals(100, $module->ponderations->sum('poids'), $module->code_module);
        }
    }

    public function test_le_referentiel_aviation_reprend_les_17_indicateurs_du_pilote(): void
    {
        $indicateurs = Indicateur::with('dimension')
            ->whereBelongsTo(Module::where('code_module', 'AVIATION')->firstOrFail(), 'module')
            ->get();

        $this->assertCount(17, $indicateurs);
        $this->assertSame(
            ['D1' => 5, 'D2' => 4, 'D3' => 4, 'D4' => 3, 'D5' => 1],
            $indicateurs->countBy(fn (Indicateur $indicateur): string => $indicateur->dimension->code_dimension)->sortKeys()->all(),
        );
    }

    public function test_les_indicateurs_inverses_et_de_satisfaction_sont_correctement_qualifies(): void
    {
        $this->assertEqualsCanonicalizing(
            ['AV-D1-01', 'AV-D2-04'],
            Indicateur::where('sens', SensIndicateur::Inverse)->pluck('code')->all(),
        );

        $this->assertSame(
            ['AV-D2-01' => CleSatisfaction::Csat, 'AV-D2-02' => CleSatisfaction::Nps, 'AV-D2-03' => CleSatisfaction::Ces],
            Indicateur::whereNotNull('cle_satisfaction')->orderBy('code')->get()->pluck('cle_satisfaction', 'code')->all(),
        );
    }

    public function test_les_periodes_ont_le_bon_trimestre(): void
    {
        $this->assertSame(36, Periode::count());
        $this->assertSame(1, Periode::where(['mois' => 3, 'annee' => 2026])->value('trimestre'));
        $this->assertSame(2, Periode::where(['mois' => 4, 'annee' => 2026])->value('trimestre'));
        $this->assertSame(4, Periode::where(['mois' => 12, 'annee' => 2026])->value('trimestre'));
    }

    public function test_le_seeder_peut_etre_relance_sans_creer_de_doublons(): void
    {
        $this->seed(ReferentielSeeder::class);

        $this->assertSame(5, Dimension::count());
        $this->assertSame(5, Module::count());
        $this->assertSame(17, Indicateur::count());
        $this->assertSame(36, Periode::count());
        $this->assertDatabaseCount('ponderation', 25);
    }
}
