<?php

namespace App\Printers\Drivers;

use App\Printers\Bambu\BambuReportClient;
use App\Printers\Contracts\PrinterDriver;
use App\Printers\PrinterConnection;
use App\Printers\PrinterSnapshot;

/**
 * Bambu Lab pela rede local (MQTT). Converte o relatório "print" do
 * pushall para o formato comum.
 */
class BambuLanDriver implements PrinterDriver
{
    private const STATES = [
        'IDLE' => PrinterSnapshot::IDLE,
        'PREPARE' => PrinterSnapshot::PREPARING,
        'SLICING' => PrinterSnapshot::PREPARING,
        'RUNNING' => PrinterSnapshot::PRINTING,
        'PAUSE' => PrinterSnapshot::PAUSED,
        'FINISH' => PrinterSnapshot::FINISHED,
        'FAILED' => PrinterSnapshot::FAILED,
    ];

    /**
     * Prefixo do número de série → modelo. Levantado pela comunidade; se o
     * modelo vier errado, basta escolher o certo no cadastro.
     */
    private const SERIAL_PREFIXES = [
        '030' => 'bambu_a1_mini',
        '039' => 'bambu_a1',
        '01P' => 'bambu_p1s',
        '00M' => 'bambu_x1c',
    ];

    public function __construct(private readonly BambuReportClient $client) {}

    public function fetch(PrinterConnection $connection): PrinterSnapshot
    {
        $report = $this->client->fetchReport($connection, (int) config('printers.timeout'));

        $raw = strtoupper((string) ($report['gcode_state'] ?? ''));
        $state = self::STATES[$raw] ?? PrinterSnapshot::UNKNOWN;
        $printing = in_array($state, [PrinterSnapshot::PRINTING, PrinterSnapshot::PAUSED, PrinterSnapshot::PREPARING], true);
        $modelKey = self::SERIAL_PREFIXES[strtoupper(substr((string) $connection->serialNumber, 0, 3))] ?? null;

        return new PrinterSnapshot(
            online: true,
            state: $state,
            rawState: $raw !== '' ? $raw : null,
            progressPercent: $printing || $state === PrinterSnapshot::FINISHED ? PrinterSnapshot::number($report['mc_percent'] ?? null) : null,
            fileName: $printing || $state === PrinterSnapshot::FINISHED ? (PrinterSnapshot::text($report['subtask_name'] ?? null) ?? PrinterSnapshot::text($report['gcode_file'] ?? null)) : null,
            currentLayer: $printing ? PrinterSnapshot::integer($report['layer_num'] ?? null) : null,
            totalLayers: $printing ? PrinterSnapshot::integer($report['total_layer_num'] ?? null) : null,
            elapsedMinutes: null,
            // mc_remaining_time já vem em minutos.
            remainingMinutes: $printing ? PrinterSnapshot::integer($report['mc_remaining_time'] ?? null) : null,
            nozzleTemp: PrinterSnapshot::number($report['nozzle_temper'] ?? null),
            nozzleTarget: PrinterSnapshot::number($report['nozzle_target_temper'] ?? null),
            bedTemp: PrinterSnapshot::number($report['bed_temper'] ?? null),
            bedTarget: PrinterSnapshot::number($report['bed_target_temper'] ?? null),
            deviceName: null,
            firmware: null,
            serialNumber: $connection->serialNumber,
            modelKey: $modelKey,
            modelName: null,
            slots: self::slots($report),
            error: $state === PrinterSnapshot::FAILED && ! empty($report['print_error']) ? 'Erro da impressora: '.$report['print_error'] : null,
            fetchedAt: now(),
        );
    }

    /**
     * Bandejas do AMS / AMS lite (4 por unidade).
     *
     * @param  array<string, mixed>  $report
     * @return list<array{slot: int, type: string|null, color: string|null, loaded: bool}>
     */
    private static function slots(array $report): array
    {
        $slots = [];

        foreach ((array) ($report['ams']['ams'] ?? []) as $unit) {
            foreach ((array) ($unit['tray'] ?? []) as $tray) {
                if (! is_array($tray)) {
                    continue;
                }

                $type = PrinterSnapshot::text($tray['tray_type'] ?? null);

                $slots[] = [
                    'slot' => (int) ($unit['id'] ?? 0) * 4 + (int) ($tray['id'] ?? 0) + 1,
                    'type' => $type,
                    'color' => PrinterSnapshot::color($tray['tray_color'] ?? null),
                    'loaded' => $type !== null,
                ];
            }
        }

        return $slots;
    }
}
