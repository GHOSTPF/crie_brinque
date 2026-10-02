<?php

namespace Database\Seeders;

use App\Models\Material;
use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    /**
     * Catálogo de demonstração (sem fotos). Preços nulos usam o preço sugerido.
     *
     * @var list<array<string, mixed>>
     */
    private const PRODUCTS = [
        ['name' => 'Dragão articulado', 'sku' => 'BRQ-0001', 'category' => 'Articulados', 'material' => 'PLA', 'color' => '#10B981', 'width_mm' => 280, 'height_mm' => 40, 'depth_mm' => 60, 'weight_grams' => 85, 'print_time_minutes' => 330, 'parts_count' => 1, 'infill_percent' => 15, 'layer_height_mm' => 0.2, 'age_range' => '6+', 'retail_price' => 59.90, 'wholesale_price' => 39.90, 'stock' => 12, 'min_stock' => 5, 'description' => 'Dragão print-in-place com 32 articulações.'],
        ['name' => 'Polvo flexível', 'sku' => 'BRQ-0002', 'category' => 'Articulados', 'material' => 'PLA', 'color' => '#EC4899', 'width_mm' => 110, 'height_mm' => 35, 'depth_mm' => 110, 'weight_grams' => 32, 'print_time_minutes' => 120, 'parts_count' => 1, 'infill_percent' => 15, 'layer_height_mm' => 0.2, 'age_range' => '3+', 'retail_price' => 24.90, 'wholesale_price' => 15.90, 'stock' => 30, 'min_stock' => 10, 'description' => 'Polvo com tentáculos articulados.'],
        ['name' => 'Carrinho de corrida', 'sku' => 'BRQ-0003', 'category' => 'Carrinhos', 'material' => 'PETG', 'color' => '#EF4444', 'width_mm' => 120, 'height_mm' => 45, 'depth_mm' => 60, 'weight_grams' => 70, 'print_time_minutes' => 240, 'parts_count' => 7, 'infill_percent' => 20, 'layer_height_mm' => 0.2, 'age_range' => '4+', 'retail_price' => null, 'wholesale_price' => null, 'stock' => 3, 'min_stock' => 5, 'description' => 'Carrinho com rodas que giram (montagem por encaixe).'],
        ['name' => 'Quebra-cabeça cubo 3x3', 'sku' => 'BRQ-0004', 'category' => 'Quebra-cabeças', 'material' => 'PLA', 'color' => '#F59E0B', 'width_mm' => 60, 'height_mm' => 60, 'depth_mm' => 60, 'weight_grams' => 95, 'print_time_minutes' => 300, 'parts_count' => 7, 'infill_percent' => 20, 'layer_height_mm' => 0.16, 'age_range' => '8+', 'retail_price' => 34.90, 'wholesale_price' => 22.90, 'stock' => 8, 'min_stock' => 4, 'description' => 'Sete peças que formam um cubo.'],
        ['name' => 'Dinossauro T-Rex', 'sku' => 'BRQ-0005', 'category' => 'Bonecos', 'material' => 'PLA', 'color' => '#3B82F6', 'width_mm' => 150, 'height_mm' => 90, 'depth_mm' => 50, 'weight_grams' => 60, 'print_time_minutes' => 210, 'parts_count' => 1, 'infill_percent' => 15, 'layer_height_mm' => 0.2, 'age_range' => '3+', 'retail_price' => 39.90, 'wholesale_price' => 25.90, 'stock' => 0, 'min_stock' => 3, 'description' => null],
    ];

    public function run(): void
    {
        $materials = Material::query()->pluck('id', 'name');

        foreach (self::PRODUCTS as $data) {
            $stock = $data['stock'];
            $materialId = $materials[$data['material']] ?? null;
            unset($data['stock'], $data['material']);

            $product = Product::query()->updateOrCreate(
                ['sku' => $data['sku']],
                [...$data, 'material_id' => $materialId, 'active' => true]
            );

            if ($product->wasRecentlyCreated && $stock > 0) {
                $product->forceFill(['stock_quantity' => $stock])->save();

                StockMovement::query()->create([
                    'product_id' => $product->id,
                    'quantity' => $stock,
                    'balance_after' => $stock,
                    'reason' => 'Estoque inicial',
                ]);
            }
        }
    }
}
