<?php

namespace Database\Factories;

use App\Models\Client;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Client>
 */
class ClientFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'raison_sociale' => fake()->unique()->company(),
            'secteur' => fake()->randomElement(['Aviation', 'Hôtellerie', 'Restauration', 'Banque', 'Mobilité']),
            'email' => fake()->companyEmail(),
            'telephone' => fake()->phoneNumber(),
            'actif' => true,
        ];
    }

    public function inactif(): static
    {
        return $this->state(fn (): array => ['actif' => false]);
    }
}
