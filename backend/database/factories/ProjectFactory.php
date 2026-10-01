<?php

namespace Database\Factories;

use App\Enums\ProjectStatus;
use App\Models\Material;
use App\Models\Project;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Project>
 */
class ProjectFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'material_id' => Material::factory(),
            'name' => ucfirst(fake()->words(3, true)),
            'description' => fake()->optional()->sentence(),
            'weight_grams' => fake()->randomFloat(2, 5, 800),
            'print_time_minutes' => fake()->numberBetween(15, 1440),
            'quantity' => fake()->numberBetween(1, 50),
            'status' => fake()->randomElement(ProjectStatus::values()),
            'wholesale_profit_margin' => null,
            'retail_profit_margin' => null,
        ];
    }

    public function status(ProjectStatus $status): static
    {
        return $this->state(fn () => ['status' => $status->value]);
    }
}
