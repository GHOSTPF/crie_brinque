<?php

namespace Database\Factories;

use App\Models\Material;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => ucfirst(fake()->words(2, true)),
            'sku' => fake()->unique()->bothify('BRQ-####'),
            'category' => fake()->randomElement(['Articulados', 'Quebra-cabeças', 'Carrinhos', 'Bonecos']),
            'description' => fake()->optional()->sentence(),
            'material_id' => Material::factory(),
            'color' => fake()->hexColor(),
            'width_mm' => fake()->randomFloat(2, 20, 200),
            'height_mm' => fake()->randomFloat(2, 20, 200),
            'depth_mm' => fake()->randomFloat(2, 20, 200),
            'weight_grams' => fake()->randomFloat(2, 10, 400),
            'print_time_minutes' => fake()->numberBetween(20, 600),
            'parts_count' => fake()->numberBetween(1, 12),
            'infill_percent' => 15,
            'layer_height_mm' => 0.2,
            'age_range' => '3+',
            'wholesale_price' => null,
            'retail_price' => null,
            'min_stock' => 0,
            'active' => true,
        ];
    }

    public function withStock(int $quantity): static
    {
        return $this->afterCreating(function (Product $product) use ($quantity) {
            $product->forceFill(['stock_quantity' => $quantity])->save();
        });
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['active' => false]);
    }
}
