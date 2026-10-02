<?php

namespace Tests\Feature;

use App\Models\Material;
use App\Models\Printer;
use App\Models\PrintJob;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PrintJobTest extends TestCase
{
    use RefreshDatabase;

    private Printer $printer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(SettingSeeder::class);
        Sanctum::actingAs(User::factory()->create());

        // Global: R$ 10/h, R$ 100/kg, R$ 0,95/kWh, manutenção 10%.
        $this->printer = Printer::factory()->create(['power_watts' => 100, 'purge_grams_per_change' => 1]);
    }

    public function test_records_partial_plate_with_loss(): void
    {
        $this->postJson('/api/print-jobs', [
            'printer_id' => $this->printer->id,
            'name' => 'Polvos',
            'printed_at' => '2026-10-01',
            'pieces_planned' => 4,
            'pieces_ok' => 3,
            'grams_per_piece' => 25,
            'print_time_minutes' => 240,
            'waste_grams' => '',
            'color_changes' => '',
            'progress_percent' => '',
        ])
            ->assertCreated()
            ->assertJsonPath('data.pieces_failed', 1)
            ->assertJsonPath('data.progress_percent', 100)
            ->assertJsonPath('data.result.status', 'partial')
            ->assertJsonPath('data.result.grams.good', 75)
            ->assertJsonPath('data.result.grams.lost', 25)
            ->assertJsonPath('data.result.costs.total', 55.42)
            ->assertJsonPath('data.result.costs.loss', 13.86);
    }

    public function test_name_defaults_to_product_and_material_price_is_used(): void
    {
        $material = Material::factory()->create(['price_per_kg' => 200]);
        $product = Product::factory()->create(['name' => 'Dragão articulado']);

        $this->postJson('/api/print-jobs', [
            'printer_id' => $this->printer->id,
            'product_id' => $product->id,
            'material_id' => $material->id,
            'printed_at' => '2026-10-01',
            'pieces_planned' => 1,
            'pieces_ok' => 1,
            'grams_per_piece' => 100,
            'print_time_minutes' => 60,
        ])
            ->assertCreated()
            ->assertJsonPath('data.name', 'Dragão articulado')
            ->assertJsonPath('data.product.name', 'Dragão articulado')
            ->assertJsonPath('data.result.costs.filament', 20)
            ->assertJsonPath('data.result.filament_price_kg', 200);
    }

    public function test_validates_print_job(): void
    {
        $this->postJson('/api/print-jobs', [
            'printer_id' => 999,
            'pieces_planned' => 2,
            'pieces_ok' => 3,
            'grams_per_piece' => 0,
            'progress_percent' => 0,
        ])->assertUnprocessable()->assertJsonValidationErrors([
            'printer_id', 'name', 'printed_at', 'pieces_ok', 'grams_per_piece', 'print_time_minutes', 'progress_percent',
        ]);
    }

    public function test_previews_failed_plate(): void
    {
        $this->postJson('/api/print-jobs/preview', [
            'printer_id' => $this->printer->id,
            'pieces_planned' => 4,
            'pieces_ok' => 0,
            'grams_per_piece' => 25,
            'print_time_minutes' => 240,
            'waste_grams' => 10,
            'color_changes' => 2,
            'progress_percent' => 50,
        ])
            ->assertOk()
            ->assertJsonPath('data.status', 'failed')
            ->assertJsonPath('data.grams.total', 56)
            ->assertJsonPath('data.costs.total', 28.37)
            ->assertJsonPath('data.costs.loss', 28.37);

        $this->assertDatabaseCount('print_jobs', 0);
    }

    public function test_lists_with_filters_and_summary(): void
    {
        $other = Printer::factory()->create(['name' => 'AD5X']);

        PrintJob::factory()->for($this->printer)->create(['pieces_planned' => 4, 'pieces_ok' => 4, 'printed_at' => '2026-09-10']);
        PrintJob::factory()->for($this->printer)->create(['pieces_planned' => 4, 'pieces_ok' => 3, 'printed_at' => '2026-09-20']);
        PrintJob::factory()->for($other)->create(['pieces_planned' => 4, 'pieces_ok' => 0, 'progress_percent' => 50, 'printed_at' => '2026-09-25']);

        $this->getJson('/api/print-jobs')
            ->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonPath('meta.summary.totals.jobs', 3)
            ->assertJsonPath('meta.summary.totals.jobs_success', 1)
            ->assertJsonPath('meta.summary.totals.pieces_ok', 7)
            ->assertJsonPath('meta.summary.totals.pieces_failed', 5)
            ->assertJsonCount(2, 'meta.summary.printers');

        $this->getJson('/api/print-jobs?status=failed')
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.printer.name', 'AD5X');

        $this->getJson("/api/print-jobs?printer={$this->printer->id}&from=2026-09-15")
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.result.status', 'partial');
    }

    public function test_updates_and_deletes_print_job(): void
    {
        $job = PrintJob::factory()->for($this->printer)->create();

        $this->putJson("/api/print-jobs/{$job->id}", [
            'printer_id' => $this->printer->id,
            'name' => 'Bandeja editada',
            'printed_at' => '2026-10-01',
            'pieces_planned' => 4,
            'pieces_ok' => 2,
            'grams_per_piece' => 25,
            'print_time_minutes' => 240,
        ])
            ->assertOk()
            ->assertJsonPath('data.name', 'Bandeja editada')
            ->assertJsonPath('data.result.status', 'partial');

        $this->deleteJson("/api/print-jobs/{$job->id}")->assertOk();
        $this->assertDatabaseMissing('print_jobs', ['id' => $job->id]);
    }
}
