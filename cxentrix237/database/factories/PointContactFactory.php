<?php

namespace Database\Factories;

use App\Models\PointContact;
use App\Models\Site;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<PointContact>
 */
class PointContactFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'libelle' => fake()->randomElement(['Entrée', 'Accueil', 'Espace restauration', 'Sortie']),
            'code_qr' => Str::lower(Str::random(12)),
            'actif' => true,
            'id_site' => Site::factory(),
        ];
    }
}
