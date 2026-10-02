<?php

namespace Tests\Feature\Printers;

use App\Enums\PrinterConnectionType;
use App\Printers\Drivers\MoonrakerDriver;
use App\Printers\PrinterConnection;
use App\Printers\PrinterConnectionException;
use App\Printers\PrinterSnapshot;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Respostas simuladas no formato da API do Moonraker (Snapmaker U1).
 */
class MoonrakerDriverTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
    }

    private function connection(?string $apiKey = null): PrinterConnection
    {
        return new PrinterConnection(PrinterConnectionType::Moonraker, '192.168.0.52', null, null, $apiKey);
    }

    /**
     * @return array<string, mixed>
     */
    public static function objects(string $state = 'printing'): array
    {
        return ['result' => ['eventtime' => 1.0, 'status' => [
            'print_stats' => [
                'state' => $state,
                'filename' => 'dragao.gcode',
                'print_duration' => 1800.0,
                'info' => ['current_layer' => 40, 'total_layer' => 200],
                'message' => '',
            ],
            'display_status' => ['progress' => 0.25],
            'extruder' => ['temperature' => 219.9, 'target' => 220.0],
            'heater_bed' => ['temperature' => 60.1, 'target' => 60.0],
            'toolhead' => ['axis_maximum' => [270.0, 270.0, 270.0, 0.0]],
        ]]];
    }

    private function fake(string $state = 'printing', string $klippy = 'ready'): void
    {
        Http::fake([
            '192.168.0.52/printer/info' => Http::response(['result' => [
                'state' => $klippy,
                'state_message' => $klippy === 'ready' ? 'Printer is ready' : 'MCU shutdown',
                'hostname' => 'snapmaker-u1',
                'software_version' => 'v0.12.0',
            ]]),
            '192.168.0.52/printer/objects/query*' => Http::response(self::objects($state)),
            '192.168.0.52/server/files/metadata*' => Http::response(['result' => [
                'estimated_time' => 7200,
                'filament_weight_total' => 85.2,
            ]]),
        ]);
    }

    public function test_reads_printing_status_with_file_metadata(): void
    {
        $this->fake();

        $snapshot = (new MoonrakerDriver)->fetch($this->connection());

        $this->assertSame(PrinterSnapshot::PRINTING, $snapshot->state);
        $this->assertSame(25.0, $snapshot->progressPercent);
        $this->assertSame('dragao.gcode', $snapshot->fileName);
        $this->assertSame(40, $snapshot->currentLayer);
        $this->assertSame(30, $snapshot->elapsedMinutes);
        // (7200 − 1800) s
        $this->assertSame(90, $snapshot->remainingMinutes);
        $this->assertSame(85.2, $snapshot->jobFilamentGrams);
        $this->assertSame(270.0, $snapshot->bedWidthMm);
        $this->assertSame('snapmaker-u1', $snapshot->deviceName);

        Http::assertSent(fn (Request $request) => str_contains($request->url(), '/server/files/metadata')
            && str_contains($request->url(), 'filename=dragao.gcode'));
    }

    public function test_idle_printer_skips_metadata(): void
    {
        $this->fake('standby');

        $snapshot = (new MoonrakerDriver)->fetch($this->connection());

        $this->assertSame(PrinterSnapshot::IDLE, $snapshot->state);
        $this->assertNull($snapshot->progressPercent);
        Http::assertNotSent(fn (Request $request) => str_contains($request->url(), 'metadata'));
    }

    public function test_klipper_shutdown_is_reported_as_failed(): void
    {
        $this->fake('printing', 'shutdown');

        $snapshot = (new MoonrakerDriver)->fetch($this->connection());

        $this->assertTrue($snapshot->online);
        $this->assertSame(PrinterSnapshot::FAILED, $snapshot->state);
        $this->assertSame('MCU shutdown', $snapshot->error);
    }

    public function test_sends_api_key_when_configured(): void
    {
        $this->fake('standby');

        (new MoonrakerDriver)->fetch($this->connection('chave-secreta'));

        Http::assertSent(fn (Request $request) => $request->hasHeader('X-Api-Key', 'chave-secreta'));
    }

    public function test_rejected_api_key(): void
    {
        Http::fake(['*' => Http::response(['error' => 'Unauthorized'], 401)]);

        $this->expectException(PrinterConnectionException::class);
        $this->expectExceptionMessage('API key');

        (new MoonrakerDriver)->fetch($this->connection('errada'));
    }
}
