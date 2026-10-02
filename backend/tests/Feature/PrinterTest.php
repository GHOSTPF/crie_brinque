<?php

namespace Tests\Feature;

use App\Models\Printer;
use App\Models\PrintJob;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PrinterTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Sanctum::actingAs(User::factory()->create());
    }

    public function test_lists_preset_models(): void
    {
        $this->getJson('/api/printers/models')
            ->assertOk()
            ->assertJsonFragment(['key' => 'bambu_a1', 'brand' => 'Bambu Lab'])
            ->assertJsonFragment(['key' => 'flashforge_ad5x', 'bed_width_mm' => 220])
            ->assertJsonFragment(['key' => 'snapmaker_u1']);
    }

    public function test_creates_printer_with_defaults(): void
    {
        $this->postJson('/api/printers', [
            'name' => 'Bambu Lab A1',
            'model' => 'bambu_a1',
            'brand' => 'Bambu Lab',
            'bed_width_mm' => 256,
            'bed_depth_mm' => 256,
            'max_height_mm' => 256,
            'edge_margin_mm' => '',
            'power_watts' => 95,
            'color_slots' => 4,
            'purge_grams_per_change' => 0.8,
        ])
            ->assertCreated()
            ->assertJsonPath('data.model_label', 'Bambu Lab A1')
            ->assertJsonPath('data.edge_margin_mm', 5)
            ->assertJsonPath('data.hourly_rate', null)
            ->assertJsonPath('data.purge_grams_per_change', 0.8)
            ->assertJsonPath('data.print_jobs_count', 0);
    }

    public function test_validates_printer(): void
    {
        $this->postJson('/api/printers', [
            'name' => '',
            'model' => 'nao-existe',
            'bed_width_mm' => 0,
            'bed_depth_mm' => -1,
        ])->assertUnprocessable()->assertJsonValidationErrors([
            'name', 'model', 'bed_width_mm', 'bed_depth_mm', 'max_height_mm',
        ]);
    }

    public function test_calculates_plate_capacity_and_full_plate_estimate(): void
    {
        $printer = Printer::factory()->create([
            'bed_width_mm' => 256, 'bed_depth_mm' => 256, 'max_height_mm' => 256, 'edge_margin_mm' => 5,
        ]);

        $this->postJson("/api/printers/{$printer->id}/capacity", [
            'width_mm' => 60,
            'depth_mm' => 40,
            'height_mm' => 30,
            'weight_grams' => 20,
            'print_time_minutes' => 30,
        ])
            ->assertOk()
            ->assertJsonPath('data.capacity.pieces', 15)
            ->assertJsonPath('data.spacing_mm', 5)
            ->assertJsonPath('data.plate.pieces', 15)
            ->assertJsonPath('data.plate.grams', 300)
            ->assertJsonPath('data.plate.minutes', 450);
    }

    public function test_printer_with_jobs_cannot_be_deleted(): void
    {
        $printer = Printer::factory()->create();
        PrintJob::factory()->for($printer)->create();

        $this->deleteJson("/api/printers/{$printer->id}")->assertStatus(409);

        $empty = Printer::factory()->create();
        $this->deleteJson("/api/printers/{$empty->id}")->assertOk();
        $this->assertDatabaseMissing('printers', ['id' => $empty->id]);
    }
}
