<?php

namespace Database\Factories;

use App\Models\JenisPupuk;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<JenisPupuk>
 */
class JenisPupukFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'kode' => strtoupper(fake()->unique()->lexify('????')),
            'nama' => fake()->word(),
        ];
    }
}
