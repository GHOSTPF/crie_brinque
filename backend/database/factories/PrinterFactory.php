<?php

namespace Database\Factories;

use App\Models\Printer;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Printer>
 */
class PrinterFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => 'Impressora '.fake()->unique()->word(),
            'model' => 'custom',
            'brand' => null,
            'bed_width_mm' => 220,
            'bed_depth_mm' => 220,
            'max_height_mm' => 250,
            'edge_margin_mm' => 5,
            'power_watts' => null,
            'hourly_rate' => null,
            'color_slots' => 1,
            'purge_grams_per_change' => 0,
            'active' => true,
            'notes' => null,
        ];
    }
}
