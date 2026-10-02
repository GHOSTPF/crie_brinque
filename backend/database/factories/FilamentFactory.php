<?php

namespace Database\Factories;

use App\Models\Filament;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Filament>
 */
class FilamentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => 'PLA '.fake()->word(),
            'brand' => fake()->randomElement(['Voolt', '3D Fila', 'Sunlu', 'eSun']),
            'material_id' => null,
            'color_name' => fake()->safeColorName(),
            'color_hex' => fake()->hexColor(),
            'diameter_mm' => 1.75,
            'spool_weight_grams' => 1000,
            'quantity' => fake()->numberBetween(0, 10),
            'open_spool_grams' => 0,
            'min_quantity' => 1,
            'price_per_spool' => fake()->randomFloat(2, 80, 200),
            'location' => null,
            'notes' => null,
        ];
    }
}
