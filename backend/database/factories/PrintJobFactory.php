<?php

namespace Database\Factories;

use App\Models\Printer;
use App\Models\PrintJob;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PrintJob>
 */
class PrintJobFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'printer_id' => Printer::factory(),
            'product_id' => null,
            'material_id' => null,
            'name' => 'Bandeja '.fake()->word(),
            'printed_at' => now()->toDateString(),
            'pieces_planned' => 4,
            'pieces_ok' => 4,
            'grams_per_piece' => 25,
            'waste_grams' => 0,
            'color_changes' => 0,
            'print_time_minutes' => 240,
            'progress_percent' => 100,
            'notes' => null,
        ];
    }
}
