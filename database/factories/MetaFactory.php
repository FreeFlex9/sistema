<?php

namespace Database\Factories;

use App\Models\Meta;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Meta> */
class MetaFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'area' => 'operacional',
            'indicador' => 'demandas_criadas',
            'valor_alvo' => fake()->numberBetween(10, 100),
        ];
    }
}
