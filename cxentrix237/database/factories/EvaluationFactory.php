<?php

namespace Database\Factories;

use App\Enums\StatutEvaluation;
use App\Models\Evaluation;
use App\Models\Periode;
use App\Models\Site;
use App\Models\Utilisateur;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Evaluation>
 */
class EvaluationFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'statut' => StatutEvaluation::Brouillon,
            'id_site' => Site::factory(),
            'id_periode' => Periode::factory(),
            'id_utilisateur' => Utilisateur::factory()->rta(),
        ];
    }
}
