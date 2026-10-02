<?php

namespace App\Printers\Drivers;

use App\Printers\Contracts\PrinterDriver;
use App\Printers\PrinterConnection;
use App\Printers\PrinterConnectionException;
use App\Printers\PrinterSnapshot;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/**
 * Flashforge AD5X / Adventurer 5M — API HTTP local (porta 8898).
 *
 *   POST http://IP:8898/detail  { serialNumber, checkCode }
 *   → { code: 0, message: "Success", detail: { status, printProgress, ... } }
 *
 * Exige o modo "LAN Only" ligado na impressora. Formato conforme a
 * documentação da comunidade (github.com/Parallel-7/flashforge-api-docs,
 * firmwares 1.1.7 e 1.2.1 do AD5X) — não há documentação oficial.
 */
class FlashforgeDriver implements PrinterDriver
{
    /**
     * status da Flashforge → estado comum.
     */
    private const STATES = [
        'ready' => PrinterSnapshot::IDLE,
        'heating' => PrinterSnapshot::PREPARING,
        'calibrate_doing' => PrinterSnapshot::PREPARING,
        'busy' => PrinterSnapshot::PRINTING,
        'printing' => PrinterSnapshot::PRINTING,
        'pausing' => PrinterSnapshot::PAUSED,
        'paused' => PrinterSnapshot::PAUSED,
        'completed' => PrinterSnapshot::FINISHED,
        'cancel' => PrinterSnapshot::CANCELLED,
        'cancelled' => PrinterSnapshot::CANCELLED,
        'error' => PrinterSnapshot::FAILED,
    ];

    public function fetch(PrinterConnection $connection): PrinterSnapshot
    {
        try {
            $response = Http::timeout(config('printers.timeout'))
                ->connectTimeout(min(3, config('printers.timeout')))
                ->acceptJson()
                ->post($connection->baseUrl().'/detail', [
                    'serialNumber' => $connection->serialNumber,
                    'checkCode' => $connection->accessCode,
                ]);
        } catch (ConnectionException $e) {
            throw PrinterConnectionException::unreachable((string) $connection->host, $connection->port(), 'o modo LAN Only está ligado?');
        }

        if ($response->status() === 401 || $response->status() === 403) {
            throw PrinterConnectionException::unauthorized('o serial e o check code');
        }

        $body = $response->json();

        if (! is_array($body) || ! array_key_exists('code', $body)) {
            throw PrinterConnectionException::invalidResponse('HTTP '.$response->status());
        }

        // code ≠ 0: serial ou check code errados (a impressora responde 200).
        if ((int) $body['code'] !== 0) {
            throw PrinterConnectionException::unauthorized('o serial e o check code ('.($body['message'] ?? 'código '.$body['code']).')');
        }

        $detail = $body['detail'] ?? null;

        if (! is_array($detail)) {
            throw PrinterConnectionException::invalidResponse('sem "detail"');
        }

        return self::snapshot($detail, $connection);
    }

    /**
     * @param  array<string, mixed>  $d
     */
    private static function snapshot(array $d, PrinterConnection $connection): PrinterSnapshot
    {
        $raw = strtolower((string) ($d['status'] ?? ''));
        $state = self::STATES[$raw] ?? PrinterSnapshot::UNKNOWN;
        $printing = in_array($state, [PrinterSnapshot::PRINTING, PrinterSnapshot::PAUSED, PrinterSnapshot::PREPARING], true);

        // printProgress vem de 0 a 1.
        $progress = PrinterSnapshot::number($d['printProgress'] ?? null);
        if ($progress !== null && $progress <= 1) {
            $progress *= 100;
        }

        // "220X220X220" → largura, profundidade, altura.
        $bed = [null, null, null];
        if (preg_match('/^\s*(\d+(?:\.\d+)?)\s*[xX×]\s*(\d+(?:\.\d+)?)\s*[xX×]\s*(\d+(?:\.\d+)?)\s*$/', (string) ($d['measure'] ?? ''), $m)) {
            $bed = [(float) $m[1], (float) $m[2], (float) $m[3]];
        }

        // Bico único reporta em "right"; o "left" fica como reserva.
        $nozzle = PrinterSnapshot::number($d['rightTemp'] ?? null) ?: PrinterSnapshot::number($d['leftTemp'] ?? null);
        $nozzleTarget = PrinterSnapshot::number($d['rightTargetTemp'] ?? null) ?: PrinterSnapshot::number($d['leftTargetTemp'] ?? null);

        $name = PrinterSnapshot::text($d['name'] ?? null);
        $isAd5x = ($d['hasMatlStation'] ?? false) || str_contains(strtolower((string) $name), 'ad5x');

        return new PrinterSnapshot(
            online: true,
            state: $state,
            rawState: $raw !== '' ? $raw : null,
            progressPercent: $printing || $state === PrinterSnapshot::FINISHED ? ($progress !== null ? round($progress, 1) : null) : null,
            fileName: $printing ? PrinterSnapshot::text($d['printFileName'] ?? null) : null,
            currentLayer: $printing ? PrinterSnapshot::integer($d['printLayer'] ?? null) : null,
            totalLayers: $printing ? PrinterSnapshot::integer($d['targetPrintLayer'] ?? null) : null,
            // printDuration: segundos decorridos; estimatedTime: segundos restantes.
            elapsedMinutes: $printing ? self::minutes($d['printDuration'] ?? null) : null,
            remainingMinutes: $printing ? self::minutes($d['estimatedTime'] ?? null) : null,
            jobFilamentGrams: $printing ? PrinterSnapshot::number($d['estimatedRightWeight'] ?? null) : null,
            nozzleTemp: $nozzle,
            nozzleTarget: $nozzleTarget,
            bedTemp: PrinterSnapshot::number($d['platTemp'] ?? null),
            bedTarget: PrinterSnapshot::number($d['platTargetTemp'] ?? null),
            deviceName: $name,
            firmware: PrinterSnapshot::text($d['firmwareVersion'] ?? null),
            serialNumber: $connection->serialNumber,
            modelKey: $isAd5x ? 'flashforge_ad5x' : null,
            modelName: $isAd5x ? 'Flashforge AD5X' : PrinterSnapshot::text($d['nozzleModel'] ?? null),
            bedWidthMm: $bed[0],
            bedDepthMm: $bed[1],
            maxHeightMm: $bed[2],
            slots: self::slots($d),
            error: ($d['errorCode'] ?? '') !== '' && $state === PrinterSnapshot::FAILED ? 'Erro da impressora: '.$d['errorCode'] : null,
            fetchedAt: now(),
        );
    }

    /**
     * Filamentos do IFS (estação de materiais do AD5X).
     *
     * @param  array<string, mixed>  $d
     * @return list<array{slot: int, type: string|null, color: string|null, loaded: bool}>
     */
    private static function slots(array $d): array
    {
        $slots = [];

        foreach ((array) ($d['matlStationInfo']['slotInfos'] ?? []) as $slot) {
            if (! is_array($slot)) {
                continue;
            }

            $slots[] = [
                'slot' => (int) ($slot['slotId'] ?? count($slots) + 1),
                'type' => PrinterSnapshot::text($slot['materialName'] ?? null),
                'color' => PrinterSnapshot::color($slot['materialColor'] ?? null),
                'loaded' => (bool) ($slot['hasFilament'] ?? false),
            ];
        }

        return $slots;
    }

    private static function minutes(mixed $seconds): ?int
    {
        $value = PrinterSnapshot::number($seconds);

        return $value === null ? null : (int) round($value / 60);
    }
}
