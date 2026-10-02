<?php

namespace Database\Seeders;

use App\Models\Material;
use App\Models\Printer;
use App\Models\PrintJob;
use App\Models\Product;
use App\Support\PrinterModels;
use Illuminate\Database\Seeder;

class PrinterSeeder extends Seeder
{
    /**
     * Impressoras da oficina (dados do modelo em PrinterModels).
     *
     * @var array<string, string>
     */
    private const PRINTERS = [
        'Bambu Lab A1' => 'bambu_a1',
        'Flashforge AD5X' => 'flashforge_ad5x',
        'Snapmaker U1' => 'snapmaker_u1',
    ];

    /**
     * Bandejas de demonstração: [impressora, produto (SKU), dias atrás, planejadas, boas, progresso %, resíduo g, trocas de cor, observação].
     *
     * @var list<array{0: string, 1: string, 2: int, 3: int, 4: int, 5: int, 6: float, 7: int, 8: string|null}>
     */
    private const JOBS = [
        ['Bambu Lab A1', 'BRQ-0002', 6, 6, 6, 100, 4, 0, null],
        ['Bambu Lab A1', 'BRQ-0005', 5, 4, 3, 100, 6, 0, 'Uma peça soltou da mesa.'],
        ['Flashforge AD5X', 'BRQ-0001', 4, 1, 1, 100, 3, 120, 'Dragão em 2 cores.'],
        ['Flashforge AD5X', 'BRQ-0002', 3, 4, 0, 35, 2, 0, 'Espaguete a 35%: bico entupido.'],
        ['Snapmaker U1', 'BRQ-0004', 2, 2, 2, 100, 5, 40, null],
        ['Snapmaker U1', 'BRQ-0002', 1, 8, 7, 100, 5, 0, 'Uma peça com falha de camada.'],
    ];

    public function run(): void
    {
        $printers = [];

        foreach (self::PRINTERS as $name => $key) {
            $model = PrinterModels::MODELS[$key];

            $printers[$name] = Printer::query()->updateOrCreate(['name' => $name], [
                'model' => $key,
                'brand' => $model['brand'],
                'bed_width_mm' => $model['bed_width_mm'],
                'bed_depth_mm' => $model['bed_depth_mm'],
                'max_height_mm' => $model['max_height_mm'],
                'edge_margin_mm' => $model['edge_margin_mm'],
                'power_watts' => $model['power_watts'],
                'color_slots' => $model['color_slots'],
                'purge_grams_per_change' => $model['purge_grams_per_change'],
            ]);
        }

        if (PrintJob::query()->exists()) {
            return;
        }

        $products = Product::query()->get()->keyBy('sku');
        $pla = Material::query()->where('name', 'PLA')->value('id');

        foreach (self::JOBS as [$printer, $sku, $daysAgo, $planned, $ok, $progress, $waste, $changes, $notes]) {
            $product = $products[$sku] ?? null;

            if (! $product) {
                continue;
            }

            PrintJob::query()->create([
                'printer_id' => $printers[$printer]->id,
                'product_id' => $product->id,
                'material_id' => $product->material_id ?? $pla,
                'name' => $product->name,
                'printed_at' => now()->subDays($daysAgo)->toDateString(),
                'pieces_planned' => $planned,
                'pieces_ok' => $ok,
                'grams_per_piece' => $product->weight_grams,
                'waste_grams' => $waste,
                'color_changes' => $changes,
                'print_time_minutes' => $product->print_time_minutes * $planned,
                'progress_percent' => $progress,
                'notes' => $notes,
            ]);
        }
    }
}
