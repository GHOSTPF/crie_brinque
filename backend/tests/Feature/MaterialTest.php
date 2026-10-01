<?php

namespace Tests\Feature;

use App\Models\Material;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class MaterialTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Sanctum::actingAs(User::factory()->create());
    }

    public function test_lists_materials_ordered_by_name(): void
    {
        Material::factory()->create(['name' => 'PLA']);
        Material::factory()->create(['name' => 'ABS']);
        Material::factory()->inactive()->create(['name' => 'Nylon']);

        $this->getJson('/api/materials')
            ->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonPath('data.0.name', 'ABS');

        $this->getJson('/api/materials?active=1')
            ->assertOk()
            ->assertJsonCount(2, 'data');
    }

    public function test_creates_material(): void
    {
        $this->postJson('/api/materials', [
            'name' => 'PETG',
            'price_per_kg' => 120.5,
            'density' => 1.27,
            'color' => '#10B981',
            'active' => true,
        ])
            ->assertCreated()
            ->assertJsonPath('data.name', 'PETG')
            ->assertJsonPath('data.price_per_kg', 120.5);
    }

    public function test_validates_material(): void
    {
        Material::factory()->create(['name' => 'PLA']);

        $this->postJson('/api/materials', [
            'name' => 'PLA',
            'price_per_kg' => -1,
            'color' => 'azul',
        ])->assertUnprocessable()->assertJsonValidationErrors(['name', 'price_per_kg', 'color']);
    }

    public function test_updates_material_keeping_its_own_unique_name(): void
    {
        $material = Material::factory()->create(['name' => 'PLA', 'price_per_kg' => 100]);

        $this->putJson("/api/materials/{$material->id}", [
            'name' => 'PLA',
            'price_per_kg' => 110,
            'active' => false,
        ])
            ->assertOk()
            ->assertJsonPath('data.price_per_kg', 110)
            ->assertJsonPath('data.active', false);
    }

    public function test_deletes_unused_material(): void
    {
        $material = Material::factory()->create();

        $this->deleteJson("/api/materials/{$material->id}")->assertOk();

        $this->assertDatabaseMissing('materials', ['id' => $material->id]);
    }

    public function test_cannot_delete_material_in_use(): void
    {
        $material = Material::factory()->create();
        Project::factory()->for($material)->create();

        $this->deleteJson("/api/materials/{$material->id}")->assertStatus(409);

        $this->assertDatabaseHas('materials', ['id' => $material->id]);
    }
}
