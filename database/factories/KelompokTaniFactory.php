<?php

namespace Database\Factories;

use App\Models\Desa;
use App\Models\KelompokTani;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<KelompokTani>
 */
class KelompokTaniFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'desa_id' => Desa::factory(),
            'kode' => fake()->unique()->numerify('KT-###'),
            'nama' => 'Kelompok '.fake()->unique()->word(),
        ];
    }
}
