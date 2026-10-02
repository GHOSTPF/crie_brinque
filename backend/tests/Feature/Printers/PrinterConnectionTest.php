<?php

namespace Tests\Feature\Printers;

use App\Models\Printer;
use App\Models\User;
use App\Printers\Bambu\BambuReportClient;
use App\Printers\PrinterConnectionException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PrinterConnectionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
        Sanctum::actingAs(User::factory()->create());
    }

    /**
     * @return array<string, mixed>
     */
    private function bambuPayload(array $overrides = []): array
    {
        return [
            'name' => 'Bambu Lab A1',
            'model' => 'bambu_a1',
            'bed_width_mm' => 256,
            'bed_depth_mm' => 256,
            'max_height_mm' => 256,
            'connection_type' => 'bambu_lan',
            'host' => '192.168.0.50',
            'serial_number' => '03919C123456789',
            'access_code' => 'Ab7cX9q2',
            ...$overrides,
        ];
    }

    public function test_lists_connection_types(): void
    {
        $this->getJson('/api/printers/connection-types')
            ->assertOk()
            ->assertJsonFragment(['value' => 'bambu_lan', 'default_port' => 8883, 'requires_access_code' => true])
            ->assertJsonFragment(['value' => 'flashforge_http', 'default_port' => 8898])
            ->assertJsonFragment(['value' => 'moonraker', 'requires_serial' => false]);
    }

    public function test_stores_connection_with_encrypted_code_that_is_never_returned(): void
    {
        $response = $this->postJson('/api/printers', $this->bambuPayload())
            ->assertCreated()
            ->assertJsonPath('data.connection.type', 'bambu_lan')
            ->assertJsonPath('data.connection.effective_port', 8883)
            ->assertJsonPath('data.connection.has_access_code', true)
            ->assertJsonMissingPath('data.access_code')
            ->assertJsonMissingPath('data.connection.access_code');

        $this->assertStringNotContainsString('Ab7cX9q2', $response->getContent());

        $stored = DB::table('printers')->value('access_code');
        $this->assertNotSame('Ab7cX9q2', $stored);
        $this->assertSame('Ab7cX9q2', Printer::query()->first()->access_code);
    }

    public function test_manual_printer_needs_no_connection_data(): void
    {
        $this->postJson('/api/printers', [
            'name' => 'Impressora antiga',
            'model' => 'custom',
            'bed_width_mm' => 200,
            'bed_depth_mm' => 200,
            'max_height_mm' => 200,
        ])
            ->assertCreated()
            ->assertJsonPath('data.connection.type', 'manual')
            ->assertJsonPath('data.connection.has_access_code', false);
    }

    public function test_validates_connection_fields(): void
    {
        $this->postJson('/api/printers', $this->bambuPayload([
            'host' => '',
            'serial_number' => 'abc def',
            'access_code' => '',
        ]))->assertUnprocessable()->assertJsonValidationErrors(['host', 'serial_number', 'access_code']);

        $this->postJson('/api/printers', $this->bambuPayload(['connection_type' => 'telnet']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['connection_type']);
    }

    public function test_only_local_network_hosts_are_accepted(): void
    {
        foreach (['8.8.8.8', 'exemplo.com.br', 'http://192.168.0.50'] as $host) {
            $this->postJson('/api/printers', $this->bambuPayload(['host' => $host]))
                ->assertUnprocessable()
                ->assertJsonValidationErrors(['host']);
        }

        foreach (['10.0.0.7', '172.20.1.2', 'impressora.local'] as $host) {
            $this->postJson('/api/printers', $this->bambuPayload(['host' => $host, 'name' => 'A1 '.$host]))->assertCreated();
        }
    }

    public function test_update_with_empty_code_keeps_the_stored_one_and_resets_status(): void
    {
        $id = $this->postJson('/api/printers', $this->bambuPayload())->json('data.id');
        Printer::query()->whereKey($id)->update(['last_status' => json_encode(['online' => true]), 'last_seen_at' => now()]);

        $this->putJson("/api/printers/{$id}", $this->bambuPayload(['access_code' => '', 'host' => '192.168.0.60']))
            ->assertOk()
            ->assertJsonPath('data.connection.host', '192.168.0.60')
            ->assertJsonPath('data.connection.has_access_code', true)
            ->assertJsonPath('data.connection.last_status', null);

        $this->assertSame('Ab7cX9q2', Printer::query()->find($id)->access_code);
    }

    public function test_probe_reads_flashforge_and_suggests_registration(): void
    {
        Http::fake(['192.168.0.51:8898/detail' => Http::response(FlashforgeDriverTest::printingDetail())]);

        $this->postJson('/api/printers/probe', [
            'connection_type' => 'flashforge_http',
            'host' => '192.168.0.51',
            'serial_number' => 'SNMOMC9900728',
            'access_code' => 'Ab7cX9q2',
        ])
            ->assertOk()
            ->assertJsonPath('data.status.online', true)
            ->assertJsonPath('data.status.state', 'printing')
            ->assertJsonPath('data.status.job.progress_percent', 42.3)
            ->assertJsonPath('data.suggestion.name', 'Flashforge AD5X')
            ->assertJsonPath('data.suggestion.model', 'flashforge_ad5x')
            ->assertJsonPath('data.suggestion.bed_width_mm', 220)
            ->assertJsonPath('data.suggestion.color_slots', 4)
            ->assertJsonPath('data.suggestion.serial_number', 'SNMOMC9900728');

        $this->assertDatabaseCount('printers', 0);
    }

    public function test_probe_reports_connection_failure_as_422(): void
    {
        Http::fake(fn () => throw new ConnectionException('timeout'));

        $this->postJson('/api/printers/probe', [
            'connection_type' => 'moonraker',
            'host' => '192.168.0.52',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['connection']);
    }

    public function test_probe_can_reuse_stored_code(): void
    {
        $client = BambuLanDriverTest::fakeClient(BambuLanDriverTest::report('IDLE'));
        $this->app->instance(BambuReportClient::class, $client);

        $id = $this->postJson('/api/printers', $this->bambuPayload())->json('data.id');

        $this->postJson('/api/printers/probe', [
            'printer_id' => $id,
            'connection_type' => 'bambu_lan',
            'host' => '192.168.0.50',
            'serial_number' => '03919C123456789',
        ])
            ->assertOk()
            ->assertJsonPath('data.status.state', 'idle')
            ->assertJsonPath('data.suggestion.model', 'bambu_a1');

        $this->assertSame('Ab7cX9q2', $client->received->accessCode);
    }

    public function test_status_saves_last_reading(): void
    {
        $this->app->instance(BambuReportClient::class, BambuLanDriverTest::fakeClient(BambuLanDriverTest::report()));
        $id = $this->postJson('/api/printers', $this->bambuPayload())->json('data.id');

        $this->getJson("/api/printers/{$id}/status")
            ->assertOk()
            ->assertJsonPath('data.status.online', true)
            ->assertJsonPath('data.status.state', 'printing')
            ->assertJsonPath('data.status.job.remaining_minutes', 47)
            ->assertJsonPath('data.last_status.job.file_name', 'polvos_x4');

        $printer = Printer::query()->find($id);
        $this->assertNotNull($printer->last_seen_at);
        $this->assertNull($printer->last_error);
    }

    public function test_offline_status_keeps_last_good_reading(): void
    {
        $this->app->instance(BambuReportClient::class, BambuLanDriverTest::fakeClient(BambuLanDriverTest::report()));
        $id = $this->postJson('/api/printers', $this->bambuPayload())->json('data.id');
        $this->getJson("/api/printers/{$id}/status")->assertOk();

        $this->app->instance(BambuReportClient::class, BambuLanDriverTest::fakeClient(
            PrinterConnectionException::unreachable('192.168.0.50', 8883),
        ));

        $this->getJson("/api/printers/{$id}/status")
            ->assertOk()
            ->assertJsonPath('data.status.online', false)
            ->assertJsonPath('data.status.state', 'offline')
            ->assertJsonPath('data.last_status.state', 'printing');

        $this->assertStringContainsString('192.168.0.50:8883', Printer::query()->find($id)->last_error);
    }

    public function test_manual_printer_has_no_live_status(): void
    {
        $printer = Printer::factory()->create();

        $this->getJson("/api/printers/{$printer->id}/status")->assertStatus(409);
    }

    public function test_simulator_works_without_a_real_printer(): void
    {
        $id = $this->postJson('/api/printers', [
            'name' => 'Teste',
            'model' => 'custom',
            'bed_width_mm' => 256,
            'bed_depth_mm' => 256,
            'max_height_mm' => 256,
            'connection_type' => 'simulator',
        ])->assertCreated()->json('data.id');

        $this->getJson("/api/printers/{$id}/status")
            ->assertOk()
            ->assertJsonPath('data.status.online', true)
            ->assertJsonPath('data.status.device.name', 'Simulador');
    }

    public function test_simulator_is_blocked_when_disabled(): void
    {
        config(['printers.simulator' => false]);

        $this->postJson('/api/printers/probe', ['connection_type' => 'simulator'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['connection_type']);
    }

    public function test_probe_command(): void
    {
        $this->artisan('printers:probe', ['type' => 'simulator'])
            ->expectsOutputToContain('Conectado!')
            ->assertSuccessful();

        Http::fake(fn () => throw new ConnectionException('timeout'));

        $this->artisan('printers:probe', ['type' => 'moonraker', 'host' => '192.168.0.52'])
            ->expectsOutputToContain('Não foi possível conectar')
            ->assertFailed();

        $this->artisan('printers:probe', ['type' => 'moonraker', 'host' => '8.8.8.8'])
            ->expectsOutputToContain('fora da rede local')
            ->assertFailed();
    }

    public function test_status_command(): void
    {
        Printer::factory()->create(['name' => 'Sim', 'connection_type' => 'simulator']);

        $this->artisan('printers:status')
            ->expectsOutputToContain('Conectando em Sim')
            ->assertSuccessful();

        $this->assertNotNull(Printer::query()->where('name', 'Sim')->value('last_seen_at'));
    }
}
