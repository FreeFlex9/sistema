<?php

namespace Database\Factories;

use App\Models\Estrategia;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Estrategia> */
class EstrategiaFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'area' => 'comercial',
            'titulo' => fake()->sentence(4),
            'descricao' => fake()->paragraph(),
            'responsavel' => fake()->name(),
            'status' => 'em_andamento',
            'progresso' => fake()->numberBetween(0, 90),
            'inicio' => now()->subDays(10)->toDateString(),
            'prazo' => now()->addDays(20)->toDateString(),
        ];
    }

    public function atrasada(): static
    {
        return $this->state(['prazo' => now()->subDays(3)->toDateString(), 'status' => 'em_andamento']);
    }
}
