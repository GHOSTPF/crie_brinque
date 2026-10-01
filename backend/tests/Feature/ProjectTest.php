<?php

namespace Tests\Feature;

use App\Enums\ProjectStatus;
use App\Models\Material;
use App\Models\Project;
use App\Models\Setting;
use App\Models\User;
use Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ProjectTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Material $pla;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(SettingSeeder::class);
        Setting::query()->where('key', Setting::PRINTER_POWER_WATTS)->update(['value' => 200]);

        $this->user = User::factory()->create();
        $this->pla = Material::factory()->create(['name' => 'PLA', 'price_per_kg' => 100]);

        Sanctum::actingAs($this->user);
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return [
            'name' => 'Suporte para celular',
            'description' => 'Teste',
            'material_id' => $this->pla->id,
            'weight_grams' => 150,
            'print_time_minutes' => 120,
            'quantity' => 10,
            'status' => 'pending',
            'wholesale_profit_margin' => null,
            'retail_profit_margin' => null,
            ...$overrides,
        ];
    }

    public function test_creates_project_and_returns_backend_calculated_costs(): void
    {
        $response = $this->postJson('/api/projects', $this->payload());

        $response->assertCreated()
            ->assertJsonPath('data.name', 'Suporte para celular')
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.status_label', 'Pendente')
            ->assertJsonPath('data.material.name', 'PLA')
            ->assertJsonPath('data.costs', [
                'filament' => 15,
                'printing' => 20,
                'energy' => 0.38,
                'maintenance' => 3.54,
                'final' => 38.92,
                'wholesale' => 50.6,
                'retail' => 62.27,
            ]);

        $this->assertDatabaseHas('projects', [
            'name' => 'Suporte para celular',
            'user_id' => $this->user->id,
        ]);
    }

    public function test_ignores_cost_values_and_owner_sent_by_the_client(): void
    {
        $other = User::factory()->create();

        $response = $this->postJson('/api/projects', $this->payload([
            'user_id' => $other->id,
            'costs' => ['final' => 1, 'retail' => 999999],
        ]));

        $response->assertCreated()->assertJsonPath('data.costs.final', 38.92);
        $this->assertSame($this->user->id, Project::query()->firstOrFail()->user_id);
    }

    public function test_validates_required_fields_and_ranges(): void
    {
        $this->postJson('/api/projects', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'name', 'material_id', 'weight_grams', 'print_time_minutes', 'quantity', 'status',
            ]);

        $this->postJson('/api/projects', $this->payload([
            'weight_grams' => -5,
            'print_time_minutes' => 0,
            'quantity' => 0,
            'status' => 'invalid',
            'material_id' => 99999,
        ]))->assertUnprocessable()->assertJsonValidationErrors([
            'weight_grams', 'print_time_minutes', 'quantity', 'status', 'material_id',
        ]);
    }

    public function test_shows_a_project(): void
    {
        $project = Project::factory()->for($this->user)->for($this->pla)->create();

        $this->getJson("/api/projects/{$project->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $project->id)
            ->assertJsonStructure(['data' => ['costs' => ['filament', 'printing', 'energy', 'maintenance', 'final', 'wholesale', 'retail']]]);
    }

    public function test_updates_project_and_recalculates_costs(): void
    {
        $project = Project::factory()->for($this->user)->for($this->pla)->create([
            'weight_grams' => 150,
            'print_time_minutes' => 120,
        ]);

        $this->putJson("/api/projects/{$project->id}", $this->payload([
            'name' => 'Suporte v2',
            'weight_grams' => 200,
            'status' => 'printing',
        ]))
            ->assertOk()
            ->assertJsonPath('data.name', 'Suporte v2')
            ->assertJsonPath('data.status', 'printing')
            ->assertJsonPath('data.costs.filament', 20);

        $this->assertDatabaseHas('projects', ['id' => $project->id, 'name' => 'Suporte v2', 'status' => 'printing']);
    }

    public function test_deletes_project(): void
    {
        $project = Project::factory()->for($this->user)->for($this->pla)->create();

        $this->deleteJson("/api/projects/{$project->id}")->assertOk();

        $this->assertDatabaseMissing('projects', ['id' => $project->id]);
    }

    public function test_cannot_access_projects_of_another_user(): void
    {
        $project = Project::factory()->for(User::factory())->for($this->pla)->create();

        $this->getJson("/api/projects/{$project->id}")->assertForbidden();
        $this->putJson("/api/projects/{$project->id}", $this->payload())->assertForbidden();
        $this->deleteJson("/api/projects/{$project->id}")->assertForbidden();
        $this->assertDatabaseHas('projects', ['id' => $project->id]);
    }

    public function test_returns_404_for_missing_project(): void
    {
        $this->getJson('/api/projects/999999')->assertNotFound()
            ->assertJson(['message' => 'Recurso não encontrado.']);
    }

    public function test_project_specific_margins_override_global_margins(): void
    {
        $this->postJson('/api/projects', $this->payload([
            'wholesale_profit_margin' => 50,
            'retail_profit_margin' => 100,
        ]))
            ->assertCreated()
            ->assertJsonPath('data.costs.final', 38.92)
            ->assertJsonPath('data.costs.wholesale', 58.38)
            ->assertJsonPath('data.costs.retail', 77.84);
    }

    public function test_costs_follow_global_settings_changes(): void
    {
        $project = Project::factory()->for($this->user)->for(
            Material::factory()->withoutPrice()
        )->create(['weight_grams' => 100, 'print_time_minutes' => 60]);

        $this->putJson('/api/settings', [
            'hourly_rate' => 20,
            'filament_price_kg' => 200,
            'electricity_price_kwh' => 0,
            'printer_power_watts' => 300,
            'maintenance_rate' => 0,
            'wholesale_profit_margin' => 30,
            'retail_profit_margin' => 60,
        ])->assertOk();

        // filamento: 0,1 × 200 = 20 · impressão: 1 × 20 = 20
        $this->getJson("/api/projects/{$project->id}")
            ->assertOk()
            ->assertJsonPath('data.costs.final', 40)
            ->assertJsonPath('data.costs.retail', 64);
    }

    public function test_preview_calculates_without_persisting(): void
    {
        $this->postJson('/api/projects/preview', [
            'weight_grams' => 150,
            'print_time_minutes' => 120,
            'material_id' => $this->pla->id,
        ])
            ->assertOk()
            ->assertJsonPath('data.costs.final', 38.92)
            ->assertJsonPath('data.costs.retail', 62.27);

        $this->assertDatabaseCount('projects', 0);
    }

    public function test_lists_projects_with_filters(): void
    {
        $petg = Material::factory()->create(['name' => 'PETG']);

        Project::factory()->for($this->user)->for($this->pla)->status(ProjectStatus::Pending)->create(['name' => 'Vaso azul']);
        Project::factory()->for($this->user)->for($petg)->status(ProjectStatus::Completed)->create(['name' => 'Vaso verde']);
        Project::factory()->for($this->user)->for($this->pla)->status(ProjectStatus::Printing)->create(['name' => 'Engrenagem']);

        $this->getJson('/api/projects?search=vaso')->assertOk()->assertJsonCount(2, 'data');
        $this->getJson('/api/projects?material='.$petg->id)->assertOk()->assertJsonCount(1, 'data');
        $this->getJson('/api/projects?status=completed')->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Vaso verde');
    }
}
