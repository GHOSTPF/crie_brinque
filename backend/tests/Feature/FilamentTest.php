<?php

namespace Tests\Feature;

use App\Models\Filament;
use App\Models\Material;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class FilamentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Sanctum::actingAs(User::factory()->create());
    }

    public function test_creates_filament_and_computes_total_weight(): void
    {
        $material = Material::factory()->create(['name' => 'PLA']);

        $this->postJson('/api/filaments', [
            'name' => 'PLA Basic',
            'brand' => 'Voolt',
            'material_id' => $material->id,
            'color_name' => 'Verde',
            'color_hex' => '#10B981',
            'diameter_mm' => 1.75,
            'spool_weight_grams' => 1000,
            'quantity' => 3,
            'open_spool_grams' => 250.5,
            'min_quantity' => 1,
            'price_per_spool' => 99.9,
            'location' => 'Prateleira A',
        ])
            ->assertCreated()
            ->assertJsonPath('data.color_name', 'Verde')
            ->assertJsonPath('data.material.name', 'PLA')
            ->assertJsonPath('data.total_grams', 3250.5)
            ->assertJsonPath('data.low_stock', false);
    }

    public function test_empty_optional_numbers_default_to_zero(): void
    {
        $this->postJson('/api/filaments', [
            'name' => 'PETG',
            'color_name' => 'Preto',
            'diameter_mm' => 1.75,
            'spool_weight_grams' => 1000,
            'quantity' => 0,
            'open_spool_grams' => '',
            'min_quantity' => '',
        ])
            ->assertCreated()
            ->assertJsonPath('data.open_spool_grams', 0)
            ->assertJsonPath('data.min_quantity', 0)
            ->assertJsonPath('data.low_stock', true);
    }

    public function test_validates_filament(): void
    {
        $this->postJson('/api/filaments', [
            'name' => '',
            'color_name' => '',
            'color_hex' => 'verde',
            'diameter_mm' => 10,
            'spool_weight_grams' => 0,
            'quantity' => -1,
        ])->assertUnprocessable()->assertJsonValidationErrors([
            'name', 'color_name', 'color_hex', 'diameter_mm', 'spool_weight_grams', 'quantity',
        ]);
    }

    public function test_updates_filament(): void
    {
        $filament = Filament::factory()->create();

        $this->putJson("/api/filaments/{$filament->id}", [
            'name' => 'PLA Silk',
            'color_name' => 'Dourado',
            'diameter_mm' => 2.85,
            'spool_weight_grams' => 750,
            'quantity' => 2,
        ])
            ->assertOk()
            ->assertJsonPath('data.name', 'PLA Silk')
            ->assertJsonPath('data.diameter_mm', 2.85)
            ->assertJsonPath('data.total_grams', 1500);
    }

    public function test_adjusts_spool_quantity_without_going_negative(): void
    {
        $filament = Filament::factory()->create(['quantity' => 2]);

        $this->postJson("/api/filaments/{$filament->id}/adjust", ['quantity' => 3])
            ->assertOk()
            ->assertJsonPath('data.quantity', 5);

        $this->postJson("/api/filaments/{$filament->id}/adjust", ['quantity' => -6])
            ->assertUnprocessable();

        $this->assertSame(5, $filament->refresh()->quantity);
    }

    public function test_deletes_filament(): void
    {
        $filament = Filament::factory()->create();

        $this->deleteJson("/api/filaments/{$filament->id}")->assertOk();

        $this->assertDatabaseMissing('filaments', ['id' => $filament->id]);
    }
}
