<?php

namespace Tests\Feature;

use App\Enums\ProjectStatus;
use App\Models\Material;
use App\Models\Project;
use App\Models\User;
use Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Material $pla;

    private Material $petg;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(SettingSeeder::class); // 300 W, margens 30% / 60%

        $this->user = User::factory()->create();
        $this->pla = Material::factory()->create(['name' => 'PLA', 'price_per_kg' => 100]);
        $this->petg = Material::factory()->create(['name' => 'PETG', 'price_per_kg' => 120]);

        Sanctum::actingAs($this->user);
    }

    public function test_returns_statistics_for_all_user_projects(): void
    {
        // Varejo por unidade = 62,61 (ver PrintCostCalculatorTest)
        Project::factory()->for($this->user)->for($this->pla)->status(ProjectStatus::Pending)->create([
            'weight_grams' => 150, 'print_time_minutes' => 120, 'quantity' => 10,
        ]);
        Project::factory()->for($this->user)->for($this->pla)->status(ProjectStatus::Completed)->create([
            'weight_grams' => 150, 'print_time_minutes' => 120, 'quantity' => 5,
        ]);
        // Projeto de outro usuário não entra nas estatísticas.
        Project::factory()->for(User::factory())->for($this->pla)->create(['quantity' => 99]);

        $this->getJson('/api/dashboard')
            ->assertOk()
            ->assertJsonPath('statistics.total_projects', 2)
            ->assertJsonPath('statistics.items_produced', 15)
            ->assertJsonPath('statistics.printing_minutes', 1800)
            ->assertJsonPath('statistics.printing_hours', 30)
            ->assertJsonPath('statistics.retail_revenue', 939.15)
            ->assertJsonCount(2, 'projects');
    }

    public function test_active_tab_lists_printing_before_pending_and_hides_completed(): void
    {
        Project::factory()->for($this->user)->for($this->pla)->status(ProjectStatus::Pending)->create(['name' => 'A pendente']);
        Project::factory()->for($this->user)->for($this->pla)->status(ProjectStatus::Completed)->create(['name' => 'B concluido']);
        Project::factory()->for($this->user)->for($this->pla)->status(ProjectStatus::Printing)->create(['name' => 'C imprimindo']);

        $response = $this->getJson('/api/dashboard?status=active')->assertOk();

        $this->assertSame(['C imprimindo', 'A pendente'], array_column($response->json('projects'), 'name'));
    }

    public function test_completed_tab_lists_only_completed_projects(): void
    {
        Project::factory()->for($this->user)->for($this->pla)->status(ProjectStatus::Pending)->create();
        Project::factory()->for($this->user)->for($this->pla)->status(ProjectStatus::Completed)->create(['name' => 'Pronto']);

        $this->getJson('/api/dashboard?status=completed')
            ->assertOk()
            ->assertJsonCount(1, 'projects')
            ->assertJsonPath('projects.0.name', 'Pronto');
    }

    public function test_filters_by_search_and_material_without_changing_statistics(): void
    {
        Project::factory()->for($this->user)->for($this->pla)->create(['name' => 'Suporte de celular']);
        Project::factory()->for($this->user)->for($this->petg)->create(['name' => 'Suporte de headset']);
        Project::factory()->for($this->user)->for($this->petg)->create(['name' => 'Vaso']);

        $this->getJson('/api/dashboard?search=SUPORTE')
            ->assertOk()
            ->assertJsonCount(2, 'projects')
            ->assertJsonPath('statistics.total_projects', 3);

        $this->getJson('/api/dashboard?search=suporte&material='.$this->petg->id)
            ->assertOk()
            ->assertJsonCount(1, 'projects')
            ->assertJsonPath('projects.0.name', 'Suporte de headset');
    }

    public function test_search_treats_wildcards_literally(): void
    {
        Project::factory()->for($this->user)->for($this->pla)->create(['name' => 'Peça 100% preenchida']);
        Project::factory()->for($this->user)->for($this->pla)->create(['name' => 'Peça comum']);

        $this->getJson('/api/dashboard?search='.urlencode('100%'))
            ->assertOk()
            ->assertJsonCount(1, 'projects');

        $this->getJson('/api/dashboard?search='.urlencode('%'))
            ->assertOk()
            ->assertJsonCount(1, 'projects');
    }

    public function test_rejects_invalid_status_filter(): void
    {
        $this->getJson('/api/dashboard?status=whatever')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('status');
    }

    public function test_empty_dashboard(): void
    {
        $this->getJson('/api/dashboard')
            ->assertOk()
            ->assertJsonPath('statistics.total_projects', 0)
            ->assertJsonPath('statistics.retail_revenue', 0)
            ->assertJsonPath('projects', []);
    }
}
