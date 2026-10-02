<?php

namespace App\Printers;

use Illuminate\Support\Carbon;

/**
 * Leitura da impressora no formato comum a todas as marcas.
 *
 * Campos que a impressora não informa ficam nulos.
 */
final readonly class PrinterSnapshot
{
    public const IDLE = 'idle';

    public const PREPARING = 'preparing';

    public const PRINTING = 'printing';

    public const PAUSED = 'paused';

    public const FINISHED = 'finished';

    public const FAILED = 'failed';

    public const CANCELLED = 'cancelled';

    public const OFFLINE = 'offline';

    public const UNKNOWN = 'unknown';

    /**
     * @param  list<array{slot: int, type: string|null, color: string|null, loaded: bool}>  $slots  filamentos carregados (AMS/IFS/cabeças)
     */
    public function __construct(
        public bool $online,
        public string $state,
        public ?string $rawState = null,
        // Trabalho atual
        public ?float $progressPercent = null,
        public ?string $fileName = null,
        public ?int $currentLayer = null,
        public ?int $totalLayers = null,
        public ?int $elapsedMinutes = null,
        public ?int $remainingMinutes = null,
        public ?float $jobFilamentGrams = null,
        // Temperaturas
        public ?float $nozzleTemp = null,
        public ?float $nozzleTarget = null,
        public ?float $bedTemp = null,
        public ?float $bedTarget = null,
        // Aparelho
        public ?string $deviceName = null,
        public ?string $firmware = null,
        public ?string $serialNumber = null,
        public ?string $modelKey = null,
        public ?string $modelName = null,
        public ?float $bedWidthMm = null,
        public ?float $bedDepthMm = null,
        public ?float $maxHeightMm = null,
        public array $slots = [],
        public ?string $error = null,
        public ?Carbon $fetchedAt = null,
    ) {}

    public static function offline(string $error): self
    {
        return new self(online: false, state: self::OFFLINE, error: $error, fetchedAt: now());
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'online' => $this->online,
            'state' => $this->state,
            'raw_state' => $this->rawState,
            'job' => [
                'progress_percent' => $this->progressPercent,
                'file_name' => $this->fileName,
                'current_layer' => $this->currentLayer,
                'total_layers' => $this->totalLayers,
                'elapsed_minutes' => $this->elapsedMinutes,
                'remaining_minutes' => $this->remainingMinutes,
                'filament_grams' => $this->jobFilamentGrams,
            ],
            'temperatures' => [
                'nozzle' => $this->nozzleTemp,
                'nozzle_target' => $this->nozzleTarget,
                'bed' => $this->bedTemp,
                'bed_target' => $this->bedTarget,
            ],
            'device' => [
                'name' => $this->deviceName,
                'firmware' => $this->firmware,
                'serial_number' => $this->serialNumber,
                'model_key' => $this->modelKey,
                'model_name' => $this->modelName,
                'bed_width_mm' => $this->bedWidthMm,
                'bed_depth_mm' => $this->bedDepthMm,
                'max_height_mm' => $this->maxHeightMm,
            ],
            'slots' => $this->slots,
            'error' => $this->error,
            'fetched_at' => ($this->fetchedAt ?? now())->toIso8601String(),
        ];
    }

    /**
     * Número com segurança (a impressora pode mandar string, null ou lixo).
     */
    public static function number(mixed $value): ?float
    {
        return is_numeric($value) ? (float) $value : null;
    }

    public static function integer(mixed $value): ?int
    {
        return is_numeric($value) ? (int) round((float) $value) : null;
    }

    public static function text(mixed $value): ?string
    {
        return is_scalar($value) && trim((string) $value) !== '' ? trim((string) $value) : null;
    }

    /**
     * "#RRGGBB" a partir de "RRGGBBAA", "#RRGGBB" ou "RRGGBB".
     */
    public static function color(mixed $value): ?string
    {
        $hex = ltrim((string) self::text($value), '#');

        return preg_match('/^[0-9A-Fa-f]{6}([0-9A-Fa-f]{2})?$/', $hex) ? '#'.strtoupper(substr($hex, 0, 6)) : null;
    }
}
