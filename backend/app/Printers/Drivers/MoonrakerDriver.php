<?php

namespace App\Printers\Drivers;

use App\Printers\Contracts\PrinterDriver;
use App\Printers\PrinterConnection;
use App\Printers\PrinterConnectionException;
use App\Printers\PrinterSnapshot;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * Klipper + Moonraker (Snapmaker U1 e outras) — API HTTP documentada em
 * moonraker.readthedocs.io:
 *
 *   GET /printer/info                     → estado do Klipper, hostname, versão
 *   GET /printer/objects/query?print_stats&display_status&extruder&heater_bed&toolhead
 *   GET /server/files/metadata?filename=  → tempo estimado e gramas do G-code
 *
 * A API key (opcional) vai no cabeçalho X-Api-Key.
 */
class MoonrakerDriver implements PrinterDriver
{
    private const STATES = [
        'standby' => PrinterSnapshot::IDLE,
        'printing' => PrinterSnapshot::PRINTING,
        'paused' => PrinterSnapshot::PAUSED,
        'complete' => PrinterSnapshot::FINISHED,
        'cancelled' => PrinterSnapshot::CANCELLED,
        'error' => PrinterSnapshot::FAILED,
    ];

    public function fetch(PrinterConnection $connection): PrinterSnapshot
    {
        $http = $this->http($connection);

        $info = $this->get($http, $connection, '/printer/info')['result'] ?? [];

        // Klipper fora do ar (shutdown/error/startup): Moonraker responde, mas sem objetos.
        $klippy = strtolower((string) ($info['state'] ?? ''));
        if ($klippy !== '' && $klippy !== 'ready') {
            return new PrinterSnapshot(
                online: true,
                state: $klippy === 'startup' ? PrinterSnapshot::PREPARING : PrinterSnapshot::FAILED,
                rawState: 'klippy_'.$klippy,
                deviceName: PrinterSnapshot::text($info['hostname'] ?? null),
                firmware: PrinterSnapshot::text($info['software_version'] ?? null),
                error: PrinterSnapshot::text($info['state_message'] ?? null),
                fetchedAt: now(),
            );
        }

        $status = $this->get($http, $connection, '/printer/objects/query', [
            'print_stats' => '',
            'display_status' => '',
            'extruder' => '',
            'heater_bed' => '',
            'toolhead' => '',
        ])['result']['status'] ?? null;

        if (! is_array($status)) {
            throw PrinterConnectionException::invalidResponse('sem "result.status"');
        }

        $stats = (array) ($status['print_stats'] ?? []);
        $raw = strtolower((string) ($stats['state'] ?? ''));
        $state = self::STATES[$raw] ?? PrinterSnapshot::UNKNOWN;
        $printing = in_array($state, [PrinterSnapshot::PRINTING, PrinterSnapshot::PAUSED], true);
        $fileName = PrinterSnapshot::text($stats['filename'] ?? null);

        $progress = PrinterSnapshot::number($status['display_status']['progress'] ?? null);
        $elapsed = PrinterSnapshot::number($stats['print_duration'] ?? null);

        // Tempo estimado e gramas vêm dos metadados do arquivo (o fatiador grava no G-code).
        $metadata = $printing && $fileName ? $this->metadata($http, $connection, $fileName) : [];
        $estimated = PrinterSnapshot::number($metadata['estimated_time'] ?? null);

        // axis_maximum = [x, y, z, e] → tamanho da mesa.
        $max = (array) ($status['toolhead']['axis_maximum'] ?? []);

        return new PrinterSnapshot(
            online: true,
            state: $state,
            rawState: $raw !== '' ? $raw : null,
            progressPercent: $printing || $state === PrinterSnapshot::FINISHED ? ($progress !== null ? round($progress * 100, 1) : null) : null,
            fileName: $printing || $state === PrinterSnapshot::FINISHED ? $fileName : null,
            currentLayer: $printing ? PrinterSnapshot::integer($stats['info']['current_layer'] ?? null) : null,
            totalLayers: $printing ? PrinterSnapshot::integer($stats['info']['total_layer'] ?? null) : null,
            elapsedMinutes: $printing && $elapsed !== null ? (int) round($elapsed / 60) : null,
            remainingMinutes: $printing && $estimated !== null && $elapsed !== null ? (int) round(max(0, $estimated - $elapsed) / 60) : null,
            jobFilamentGrams: PrinterSnapshot::number($metadata['filament_weight_total'] ?? null),
            nozzleTemp: PrinterSnapshot::number($status['extruder']['temperature'] ?? null),
            nozzleTarget: PrinterSnapshot::number($status['extruder']['target'] ?? null),
            bedTemp: PrinterSnapshot::number($status['heater_bed']['temperature'] ?? null),
            bedTarget: PrinterSnapshot::number($status['heater_bed']['target'] ?? null),
            deviceName: PrinterSnapshot::text($info['hostname'] ?? null),
            firmware: PrinterSnapshot::text($info['software_version'] ?? null),
            serialNumber: $connection->serialNumber,
            modelKey: null,
            modelName: null,
            bedWidthMm: PrinterSnapshot::number($max[0] ?? null),
            bedDepthMm: PrinterSnapshot::number($max[1] ?? null),
            maxHeightMm: PrinterSnapshot::number($max[2] ?? null),
            error: $state === PrinterSnapshot::FAILED ? PrinterSnapshot::text($stats['message'] ?? null) : null,
            fetchedAt: now(),
        );
    }

    private function http(PrinterConnection $connection): PendingRequest
    {
        $http = Http::baseUrl($connection->baseUrl())
            ->timeout(config('printers.timeout'))
            ->connectTimeout(min(3, config('printers.timeout')))
            ->acceptJson();

        return $connection->accessCode ? $http->withHeaders(['X-Api-Key' => $connection->accessCode]) : $http;
    }

    /**
     * @param  array<string, string>  $query
     * @return array<string, mixed>
     */
    private function get(PendingRequest $http, PrinterConnection $connection, string $path, array $query = []): array
    {
        try {
            $response = $http->get($path, $query);
        } catch (ConnectionException) {
            throw PrinterConnectionException::unreachable((string) $connection->host, $connection->port());
        }

        return $this->json($response);
    }

    /**
     * Metadados são opcionais: se falharem, o resto da leitura continua valendo.
     *
     * @return array<string, mixed>
     */
    private function metadata(PendingRequest $http, PrinterConnection $connection, string $fileName): array
    {
        try {
            $response = $http->get('/server/files/metadata', ['filename' => $fileName]);
        } catch (ConnectionException) {
            return [];
        }

        return $response->successful() ? (array) ($response->json('result') ?? []) : [];
    }

    /**
     * @return array<string, mixed>
     */
    private function json(Response $response): array
    {
        if ($response->status() === 401 || $response->status() === 403) {
            throw PrinterConnectionException::unauthorized('a API key do Moonraker');
        }

        $body = $response->json();

        if (! $response->successful() || ! is_array($body)) {
            throw PrinterConnectionException::invalidResponse('HTTP '.$response->status());
        }

        return $body;
    }
}
