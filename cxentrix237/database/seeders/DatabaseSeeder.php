<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Référentiel toujours ; démonstration DOUALAIR (comptes et évaluation d'octobre 2026) hors production uniquement.
     */
    public function run(): void
    {
        $this->call(ReferentielSeeder::class);

        if (! app()->isProduction()) {
            $this->call([DemoDoualairSeeder::class, DemoHistoriqueSeeder::class, DemoEvaluationSeeder::class, DemoHistoriqueActionsSeeder::class]);
        }
    }
}
