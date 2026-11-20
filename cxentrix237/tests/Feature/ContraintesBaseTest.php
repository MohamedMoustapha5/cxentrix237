<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Evaluation;
use App\Models\Indicateur;
use App\Models\Module;
use App\Models\PointContact;
use App\Models\Site;
use App\Models\Utilisateur;
use Database\Seeders\ReferentielSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContraintesBaseTest extends TestCase
{
    use RefreshDatabase;

    public function test_un_site_ne_peut_avoir_qu_une_evaluation_par_periode(): void
    {
        $evaluation = Evaluation::factory()->create();

        $this->expectException(UniqueConstraintViolationException::class);

        Evaluation::factory()->create([
            'id_site' => $evaluation->id_site,
            'id_periode' => $evaluation->id_periode,
        ]);
    }

    public function test_le_code_qr_d_un_point_de_contact_est_unique(): void
    {
        PointContact::factory()->create(['code_qr' => 'unique-qr']);

        $this->expectException(UniqueConstraintViolationException::class);

        PointContact::factory()->create(['code_qr' => 'unique-qr']);
    }

    public function test_le_code_d_un_indicateur_est_unique_dans_un_module(): void
    {
        $this->seed(ReferentielSeeder::class);
        $existant = Indicateur::where('code', 'AV-D1-01')->firstOrFail();

        $this->expectException(UniqueConstraintViolationException::class);

        Indicateur::create([
            'code' => 'AV-D1-01',
            'libelle' => 'Doublon',
            'type' => 'TAUX',
            'id_module' => $existant->id_module,
            'id_dimension' => $existant->id_dimension,
        ]);
    }

    public function test_le_meme_code_d_indicateur_est_autorise_dans_un_autre_module(): void
    {
        $this->seed(ReferentielSeeder::class);
        $existant = Indicateur::where('code', 'AV-D1-01')->firstOrFail();

        Indicateur::create([
            'code' => 'AV-D1-01',
            'libelle' => 'Même code, module Banking',
            'type' => 'TAUX',
            'id_module' => Module::where('code_module', 'BANKING')->value('id_module'),
            'id_dimension' => $existant->id_dimension,
        ]);

        $this->assertSame(2, Indicateur::where('code', 'AV-D1-01')->count());
    }

    public function test_l_email_d_un_utilisateur_est_unique(): void
    {
        Utilisateur::factory()->create(['email' => 'doublon@exemple.test']);

        $this->expectException(UniqueConstraintViolationException::class);

        Utilisateur::factory()->create(['email' => 'doublon@exemple.test']);
    }

    public function test_un_client_qui_a_des_sites_ne_peut_pas_etre_supprime(): void
    {
        $site = Site::factory()->create();

        $this->expectException(QueryException::class);

        $site->client->delete();
    }

    public function test_supprimer_un_client_sans_site_detache_ses_utilisateurs(): void
    {
        $client = Client::factory()->create();
        $utilisateur = Utilisateur::factory()->create(['id_client' => $client->id_client]);

        $client->delete();

        $this->assertNull($utilisateur->fresh()->id_client);
    }
}
