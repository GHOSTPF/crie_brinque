<?php

namespace App\Support;

use App\Models\PrintJob;

/**
 * Dados de uma bandeja (salva ou em edição) necessários ao cálculo de perdas.
 *
 * Campos nulos de preço/impressora significam "usar o parâmetro global".
 */
final readonly class PrintJobInput
{
    public function __construct(
        public int $piecesPlanned,
        public int $piecesOk,
        public float $gramsPerPiece,
        public int $printTimeMinutes,
        public float $wasteGrams = 0,
        public int $colorChanges = 0,
        public float $purgeGramsPerChange = 0,
        public int $progressPercent = 100,
        public ?float $materialPricePerKg = null,
        public ?float $printerPowerWatts = null,
        public ?float $printerHourlyRate = null,
    ) {}

    /**
     * Requer printer e material carregados.
     */
    public static function fromPrintJob(PrintJob $job): self
    {
        $printer = $job->printer;

        return new self(
            piecesPlanned: (int) $job->pieces_planned,
            piecesOk: (int) $job->pieces_ok,
            gramsPerPiece: (float) $job->grams_per_piece,
            printTimeMinutes: (int) $job->print_time_minutes,
            wasteGrams: (float) $job->waste_grams,
            colorChanges: (int) $job->color_changes,
            purgeGramsPerChange: (float) $printer->purge_grams_per_change,
            progressPercent: (int) $job->progress_percent,
            materialPricePerKg: self::nullableFloat($job->material?->price_per_kg),
            printerPowerWatts: self::nullableFloat($printer->power_watts),
            printerHourlyRate: self::nullableFloat($printer->hourly_rate),
        );
    }

    private static function nullableFloat(mixed $value): ?float
    {
        return $value === null || $value === '' ? null : (float) $value;
    }
}
