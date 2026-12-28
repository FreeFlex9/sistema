<?php

namespace Database\Factories;

use App\Models\Lancamento;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Lancamento> */
class LancamentoFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'tipo' => Lancamento::GANHO,
            'descricao' => fake()->sentence(3),
            'valor' => fake()->numberBetween(100, 1000),
            'data' => now(config('freeflex.fuso'))->toDateString(),
        ];
    }

    public function gasto(): static
    {
        return $this->state(['tipo' => Lancamento::GASTO]);
    }
}
