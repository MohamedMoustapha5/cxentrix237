<?php

namespace Database\Factories;

use App\Models\Periode;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Periode>
 */
class PeriodeFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $mois = fake()->numberBetween(1, 12);

        return [
            'mois' => $mois,
            'annee' => fake()->unique()->numberBetween(2000, 2999),
            'trimestre' => Periode::trimestreDuMois($mois),
        ];
    }
}
