<?php

namespace Database\Factories;

use App\Models\Material;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Material>
 */
class MaterialFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->bothify('Material ??-###'),
            'price_per_kg' => fake()->randomFloat(2, 80, 300),
            'density' => fake()->randomFloat(3, 1, 1.4),
            'color' => fake()->hexColor(),
            'active' => true,
        ];
    }

    public function withoutPrice(): static
    {
        return $this->state(fn () => ['price_per_kg' => null]);
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['active' => false]);
    }
}
