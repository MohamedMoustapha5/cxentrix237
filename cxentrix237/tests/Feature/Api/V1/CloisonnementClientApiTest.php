<?php

namespace Tests\Feature\Api\V1;

use App\Enums\Role;
use App\Models\Client;
use App\Models\Site;
use App\Models\Utilisateur;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CloisonnementClientApiTest extends TestCase
{
    use RefreshDatabase;

    private Client $clientA;

    private Client $clientB;

    protected function setUp(): void
    {
        parent::setUp();

        $this->clientA = Site::factory()->create()->client;
        $this->clientB = Site::factory()->create()->client;
    }

    public function test_un_utilisateur_client_ne_voit_que_son_entreprise(): void
    {
        Sanctum::actingAs(Utilisateur::factory()->create(['id_client' => $this->clientA->id_client]));

        $this->getJson(route('api.v1.clients.index'))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $this->clientA->id_client)
            ->assertJsonCount(1, 'data.0.sites');
    }

    public function test_un_utilisateur_client_ne_peut_pas_ouvrir_une_autre_entreprise(): void
    {
        Sanctum::actingAs(Utilisateur::factory()->create(['id_client' => $this->clientA->id_client]));

        $this->getJson(route('api.v1.clients.show', $this->clientA))->assertOk();
        $this->getJson(route('api.v1.clients.show', $this->clientB))->assertForbidden();
    }

    public function test_le_personnel_rta_voit_tous_les_clients(): void
    {
        Sanctum::actingAs(Utilisateur::factory()->rta(Role::Consultant)->create());

        $this->getJson(route('api.v1.clients.index'))->assertOk()->assertJsonCount(2, 'data');
        $this->getJson(route('api.v1.clients.show', $this->clientB))->assertOk();
    }

    public function test_les_clients_exigent_une_authentification(): void
    {
        $this->getJson(route('api.v1.clients.index'))->assertUnauthorized();
    }
}
