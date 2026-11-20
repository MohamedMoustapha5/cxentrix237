<?php

namespace Database\Factories;

use App\Enums\Role;
use App\Models\Client;
use App\Models\Utilisateur;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<Utilisateur>
 */
class UtilisateurFactory extends Factory
{
    /**
     * Mot de passe partagé par les utilisateurs générés, haché une seule fois.
     */
    protected static ?string $motDePasse;

    /**
     * Par défaut : un manager rattaché à un client.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nom' => fake()->lastName(),
            'prenom' => fake()->firstName(),
            'email' => fake()->unique()->safeEmail(),
            'mot_de_passe' => static::$motDePasse ??= Hash::make('password'),
            'role' => Role::Manager,
            'actif' => true,
            'id_client' => Client::factory(),
            'remember_token' => Str::random(10),
        ];
    }

    /**
     * Personnel RTA (super administrateur ou consultant) : aucun client rattaché.
     */
    public function rta(Role $role = Role::Consultant): static
    {
        return $this->state(fn (): array => [
            'role' => $role,
            'id_client' => null,
        ]);
    }

    public function role(Role $role): static
    {
        return $this->state(fn (): array => ['role' => $role]);
    }

    public function inactif(): static
    {
        return $this->state(fn (): array => ['actif' => false]);
    }
}
