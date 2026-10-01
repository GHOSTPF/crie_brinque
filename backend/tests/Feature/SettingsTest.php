<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\User;
use Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class SettingsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Sanctum::actingAs(User::factory()->create());
    }

    /**
     * @return array<string, float|int>
     */
    private function payload(array $overrides = []): array
    {
        return [
            'hourly_rate' => 12.5,
            'filament_price_kg' => 110,
            'electricity_price_kwh' => 0.89,
            'printer_power_watts' => 250,
            'maintenance_rate' => 8,
            'wholesale_profit_margin' => 35,
            'retail_profit_margin' => 70,
            ...$overrides,
        ];
    }

    public function test_returns_defaults_when_nothing_is_stored(): void
    {
        $this->getJson('/api/settings')
            ->assertOk()
            ->assertJsonPath('data.hourly_rate', 10)
            ->assertJsonPath('data.printer_power_watts', 300)
            ->assertJsonPath('data.retail_profit_margin', 60);
    }

    public function test_returns_stored_settings(): void
    {
        $this->seed(SettingSeeder::class);

        $this->getJson('/api/settings')
            ->assertOk()
            ->assertJsonPath('data.electricity_price_kwh', 0.95)
            ->assertJsonPath('data.maintenance_rate', 10);
    }

    public function test_updates_settings(): void
    {
        $this->seed(SettingSeeder::class);

        $this->putJson('/api/settings', $this->payload())
            ->assertOk()
            ->assertJsonPath('data.hourly_rate', 12.5)
            ->assertJsonPath('data.retail_profit_margin', 70);

        $this->assertSame('12.5000', Setting::query()->where('key', 'hourly_rate')->value('value'));
        $this->assertDatabaseCount('settings', count(Setting::DEFAULTS));
    }

    public function test_validates_settings(): void
    {
        $this->putJson('/api/settings', $this->payload([
            'hourly_rate' => -1,
            'maintenance_rate' => 150,
            'printer_power_watts' => 0,
            'retail_profit_margin' => 'abc',
        ]))->assertUnprocessable()->assertJsonValidationErrors([
            'hourly_rate', 'maintenance_rate', 'printer_power_watts', 'retail_profit_margin',
        ]);
    }
}
