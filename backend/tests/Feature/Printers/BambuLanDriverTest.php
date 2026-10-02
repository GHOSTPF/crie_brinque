<?php

namespace Tests\Feature\Printers;

use App\Enums\PrinterConnectionType;
use App\Printers\Bambu\BambuReportClient;
use App\Printers\Drivers\BambuLanDriver;
use App\Printers\PrinterConnection;
use App\Printers\PrinterConnectionException;
use App\Printers\PrinterSnapshot;
use Tests\TestCase;

/**
 * Relatório "print" simulado no formato do pushall da Bambu Lab (MQTT).
 */
class BambuLanDriverTest extends TestCase
{
    /**
     * @return array<string, mixed>
     */
    public static function report(string $state = 'RUNNING'): array
    {
        return [
            'gcode_state' => $state,
            'mc_percent' => 63,
            'mc_remaining_time' => 47,
            'subtask_name' => 'polvos_x4',
            'gcode_file' => '/data/Metadata/plate_1.gcode',
            'layer_num' => 120,
            'total_layer_num' => 190,
            'nozzle_temper' => 219.8,
            'nozzle_target_temper' => 220,
            'bed_temper' => 65.0,
            'bed_target_temper' => 65,
            'print_error' => 0,
            'ams' => ['ams' => [[
                'id' => '0',
                'tray' => [
                    ['id' => '0', 'tray_type' => 'PLA', 'tray_color' => 'EC4899FF'],
                    ['id' => '1', 'tray_type' => 'PETG', 'tray_color' => 'EF4444FF'],
                    ['id' => '2'],
                ],
            ]]],
        ];
    }

    /**
     * Cliente falso: devolve o relatório e guarda a conexão recebida.
     *
     * @param  array<string, mixed>|PrinterConnectionException  $result
     */
    public static function fakeClient(array|PrinterConnectionException $result): BambuReportClient
    {
        return new class($result) implements BambuReportClient
        {
            public ?PrinterConnection $received = null;

            public function __construct(private readonly array|PrinterConnectionException $result) {}

            public function fetchReport(PrinterConnection $connection, int $timeoutSeconds): array
            {
                $this->received = $connection;

                if ($this->result instanceof PrinterConnectionException) {
                    throw $this->result;
                }

                return $this->result;
            }
        };
    }

    private function connection(string $serial = '03919C123456789'): PrinterConnection
    {
        return new PrinterConnection(PrinterConnectionType::BambuLan, '192.168.0.50', null, $serial, '12345678');
    }

    public function test_reads_running_report(): void
    {
        $client = self::fakeClient(self::report());

        $snapshot = (new BambuLanDriver($client))->fetch($this->connection());

        $this->assertSame(PrinterSnapshot::PRINTING, $snapshot->state);
        $this->assertSame(63.0, $snapshot->progressPercent);
        $this->assertSame(47, $snapshot->remainingMinutes);
        $this->assertSame('polvos_x4', $snapshot->fileName);
        $this->assertSame(120, $snapshot->currentLayer);
        $this->assertSame(65.0, $snapshot->bedTemp);
        // Prefixo 039 → A1.
        $this->assertSame('bambu_a1', $snapshot->modelKey);
        $this->assertCount(3, $snapshot->slots);
        $this->assertSame(['slot' => 1, 'type' => 'PLA', 'color' => '#EC4899', 'loaded' => true], $snapshot->slots[0]);
        $this->assertFalse($snapshot->slots[2]['loaded']);
        $this->assertSame(8883, $client->received->port());
    }

    public function test_finished_and_idle_states(): void
    {
        $finished = (new BambuLanDriver(self::fakeClient(self::report('FINISH'))))->fetch($this->connection());
        $this->assertSame(PrinterSnapshot::FINISHED, $finished->state);
        $this->assertNull($finished->remainingMinutes);

        $idle = (new BambuLanDriver(self::fakeClient(self::report('IDLE'))))->fetch($this->connection('01P00A000000000'));
        $this->assertSame(PrinterSnapshot::IDLE, $idle->state);
        $this->assertNull($idle->progressPercent);
        $this->assertSame('bambu_p1s', $idle->modelKey);
    }

    public function test_connection_errors_bubble_up(): void
    {
        $driver = new BambuLanDriver(self::fakeClient(PrinterConnectionException::unauthorized('o access code')));

        $this->expectException(PrinterConnectionException::class);
        $this->expectExceptionMessage('access code');

        $driver->fetch($this->connection());
    }
}
