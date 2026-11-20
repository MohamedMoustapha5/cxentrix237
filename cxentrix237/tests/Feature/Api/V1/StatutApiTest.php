<?php

namespace Tests\Feature\Api\V1;

use Database\Seeders\ReferentielSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StatutApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_le_statut_de_l_api_est_public_et_resume_le_referentiel(): void
    {
        $this->seed(ReferentielSeeder::class);

        $this->getJson(route('api.v1.statut'))
            ->assertOk()
            ->assertExactJson([
                'application' => config('app.name'),
                'version_api' => 'v1',
                'referentiel' => ['dimensions' => 5, 'modules' => 5, 'indicateurs' => 17],
            ]);
    }

    public function test_le_frontend_react_peut_appeler_l_api_depuis_une_autre_origine(): void
    {
        $this->getJson(route('api.v1.statut'), ['Origin' => 'http://172.20.10.4:5173'])
            ->assertOk()
            ->assertHeader('Access-Control-Allow-Origin', '*');
    }
}
