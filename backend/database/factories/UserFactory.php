<?php

namespace Database\Factories;

use App\Enums\Sexo;
use App\Enums\TipoConta;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
            'tipo_conta' => TipoConta::Competidor,
            'cpf' => fake()->unique()->numerify('###########'),
            'telefone' => fake()->numerify('###########'),
            'data_nascimento' => fake()->dateTimeBetween('-60 years', '-19 years')->format('Y-m-d'),
            'sexo' => fake()->randomElement(Sexo::cases()),
        ];
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }

    public function competidor(): static
    {
        return $this->state(fn (array $attributes) => [
            'tipo_conta' => TipoConta::Competidor,
        ]);
    }

    public function competidorResponsavel(): static
    {
        return $this->state(fn (array $attributes) => [
            'tipo_conta' => TipoConta::CompetidorResponsavel,
        ]);
    }

    public function responsavel(): static
    {
        return $this->state(fn (array $attributes) => [
            'tipo_conta' => TipoConta::Responsavel,
        ]);
    }

    public function organizador(): static
    {
        return $this->state(fn (array $attributes) => [
            'tipo_conta' => TipoConta::Organizador,
        ]);
    }
}
