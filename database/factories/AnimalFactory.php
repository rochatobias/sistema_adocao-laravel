<?php

namespace Database\Factories;

use App\Models\Animal;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Animal>
 */
class AnimalFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nome' => fake()->firstName(),
            'especie' => fake()->randomElement(['Cachorro', 'Gato', 'Coelho']),
            'idade_anos' => fake()->numberBetween(0, 15),
            'porte' => fake()->randomElement(['Pequeno', 'Médio', 'Grande']),
            'vacinado' => fake()->boolean(),
            'descricao' => fake()->optional()->sentence(),
            'status' => Animal::STATUS_DISPONIVEL,
        ];
    }

    public function emProcesso(): static
    {
        return $this->state(fn () => ['status' => Animal::STATUS_EM_PROCESSO]);
    }

    public function adotado(): static
    {
        return $this->state(fn () => ['status' => Animal::STATUS_ADOTADO]);
    }
}
