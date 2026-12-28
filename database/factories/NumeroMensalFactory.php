<?php

namespace Database\Factories;

use App\Models\NumeroMensal;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<NumeroMensal> */
class NumeroMensalFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'area' => 'marketing',
            'chave' => 'seguidores_instagram',
            'mes' => now(config('freeflex.fuso'))->format('Y-m'),
            'valor' => fake()->numberBetween(100, 10000),
        ];
    }
}
