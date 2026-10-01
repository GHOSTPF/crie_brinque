<?php

namespace Database\Seeders;

use App\Models\Material;
use Illuminate\Database\Seeder;

class MaterialSeeder extends Seeder
{
    /**
     * Preço por kg em R$ e densidade em g/cm³.
     *
     * @var list<array{name: string, price_per_kg: float, density: float, color: string}>
     */
    private const MATERIALS = [
        ['name' => 'PLA', 'price_per_kg' => 100.00, 'density' => 1.240, 'color' => '#3B82F6'],
        ['name' => 'PETG', 'price_per_kg' => 120.00, 'density' => 1.270, 'color' => '#10B981'],
        ['name' => 'ABS', 'price_per_kg' => 110.00, 'density' => 1.040, 'color' => '#F59E0B'],
        ['name' => 'TPU', 'price_per_kg' => 180.00, 'density' => 1.210, 'color' => '#EC4899'],
        ['name' => 'Resina', 'price_per_kg' => 250.00, 'density' => 1.100, 'color' => '#8B5CF6'],
    ];

    public function run(): void
    {
        foreach (self::MATERIALS as $material) {
            Material::query()->updateOrCreate(
                ['name' => $material['name']],
                [...$material, 'active' => true]
            );
        }
    }
}
