<?php

namespace Database\Seeders;

use App\Models\Filament;
use App\Models\Material;
use Illuminate\Database\Seeder;

class FilamentSeeder extends Seeder
{
    /**
     * @var list<array<string, mixed>>
     */
    private const FILAMENTS = [
        ['name' => 'PLA Basic', 'brand' => 'Voolt', 'material' => 'PLA', 'color_name' => 'Verde', 'color_hex' => '#10B981', 'diameter_mm' => 1.75, 'spool_weight_grams' => 1000, 'quantity' => 4, 'open_spool_grams' => 420, 'min_quantity' => 2, 'price_per_spool' => 99.90, 'location' => 'Prateleira A'],
        ['name' => 'PLA Basic', 'brand' => 'Voolt', 'material' => 'PLA', 'color_name' => 'Rosa', 'color_hex' => '#EC4899', 'diameter_mm' => 1.75, 'spool_weight_grams' => 1000, 'quantity' => 2, 'open_spool_grams' => 0, 'min_quantity' => 2, 'price_per_spool' => 99.90, 'location' => 'Prateleira A'],
        ['name' => 'PLA Silk', 'brand' => 'Sunlu', 'material' => 'PLA', 'color_name' => 'Dourado', 'color_hex' => '#EAB308', 'diameter_mm' => 1.75, 'spool_weight_grams' => 1000, 'quantity' => 1, 'open_spool_grams' => 650, 'min_quantity' => 1, 'price_per_spool' => 129.90, 'location' => 'Prateleira B'],
        ['name' => 'PETG', 'brand' => '3D Fila', 'material' => 'PETG', 'color_name' => 'Vermelho', 'color_hex' => '#EF4444', 'diameter_mm' => 1.75, 'spool_weight_grams' => 1000, 'quantity' => 3, 'open_spool_grams' => 0, 'min_quantity' => 1, 'price_per_spool' => 119.90, 'location' => 'Prateleira B'],
        ['name' => 'TPU 95A', 'brand' => 'eSun', 'material' => 'TPU', 'color_name' => 'Preto', 'color_hex' => '#18181B', 'diameter_mm' => 1.75, 'spool_weight_grams' => 500, 'quantity' => 0, 'open_spool_grams' => 180, 'min_quantity' => 1, 'price_per_spool' => 95.00, 'location' => 'Caixa seca'],
    ];

    public function run(): void
    {
        $materials = Material::query()->pluck('id', 'name');

        foreach (self::FILAMENTS as $data) {
            $materialId = $materials[$data['material']] ?? null;
            unset($data['material']);

            Filament::query()->updateOrCreate(
                ['name' => $data['name'], 'brand' => $data['brand'], 'color_name' => $data['color_name']],
                [...$data, 'material_id' => $materialId]
            );
        }
    }
}
