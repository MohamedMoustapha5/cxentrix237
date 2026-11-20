<?php

namespace Database\Factories;

use App\Models\Client;
use App\Models\Site;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Site>
 */
class SiteFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nom_site' => 'Site '.fake()->city(),
            'ville' => fake()->randomElement(['Douala', 'Yaoundé', 'Garoua', 'Bafoussam']),
            'adresse' => fake()->streetAddress(),
            'id_client' => Client::factory(),
        ];
    }
}
