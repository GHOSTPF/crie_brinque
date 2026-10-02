<?php

namespace App\Services;

use App\Models\PrintJob;
use App\Support\CostInput;
use App\Support\CostParameters;
use App\Support\PrintJobInput;
use App\Support\PrintJobResult;

/**
 * Perdas e custos de uma bandeja impressa. Reaproveita o PrintCostCalculator
 * (filamento, impressão, energia e manutenção) com o consumo e o valor da
 * hora da impressora.
 *
 *   fração usada    = progresso / 100   (falha no meio → só o que imprimiu)
 *   gramas modelo   = g/peça × peças planejadas × fração
 *   gramas purga    = trocas de cor × g/troca da impressora × fração
 *   gramas resíduo  = suportes/brim/torre × fração
 *   total gasto     = modelo + purga + resíduo
 *   aproveitado     = g/peça × peças boas
 *   perdido         = total gasto − aproveitado
 *   eficiência      = aproveitado / total gasto × 100
 *
 *   custo total          = custo (total gasto, minutos × fração)
 *   custo esperado/peça  = custo da bandeja inteira sem falhas / peças planejadas
 *   custo por peça boa   = custo total / peças boas
 *   custo perdido        = custo total − custo esperado da bandeja × boas / planejadas
 *   filamento perdido    = gramas perdidas × preço/kg
 */
class PrintJobCalculator
{
    public function __construct(private readonly PrintCostCalculator $costs) {}

    public function calculate(PrintJobInput $input, CostParameters $parameters): PrintJobResult
    {
        $parameters = $parameters->withPrinter($input->printerPowerWatts, $input->printerHourlyRate);
        $fraction = max(1, min(100, $input->progressPercent)) / 100;
        $piecesOk = min($input->piecesOk, $input->piecesPlanned);

        $fullModel = $input->gramsPerPiece * $input->piecesPlanned;
        $fullPurge = $input->colorChanges * $input->purgeGramsPerChange;
        $fullTotal = $fullModel + $fullPurge + $input->wasteGrams;

        $model = self::grams($fullModel * $fraction);
        $purge = self::grams($fullPurge * $fraction);
        $waste = self::grams($input->wasteGrams * $fraction);
        $total = self::grams($model + $purge + $waste);

        $good = self::grams(min($input->gramsPerPiece * $piecesOk, $model));
        $failed = self::grams(max(0, $model - $good));
        $lost = self::grams($total - $good);

        $minutesUsed = (int) round($input->printTimeMinutes * $fraction);

        $costs = $this->costs->calculate(
            new CostInput($total, $minutesUsed, $input->materialPricePerKg),
            $parameters,
        );
        $fullPlate = $this->costs->calculate(
            new CostInput(self::grams($fullTotal), $input->printTimeMinutes, $input->materialPricePerKg),
            $parameters,
        );

        $lossCost = PrintCostCalculator::money(max(0, $costs->final - $fullPlate->final * $piecesOk / $input->piecesPlanned));

        return new PrintJobResult(
            status: match (true) {
                $piecesOk >= $input->piecesPlanned => PrintJob::SUCCESS,
                $piecesOk > 0 => PrintJob::PARTIAL,
                default => PrintJob::FAILED,
            },
            modelGrams: $model,
            purgeGrams: $purge,
            wasteGrams: $waste,
            totalGrams: $total,
            goodGrams: $good,
            failedGrams: $failed,
            lostGrams: $lost,
            efficiencyPercent: $total > 0 ? round($good / $total * 100, 1) : 0.0,
            minutesUsed: $minutesUsed,
            costs: $costs,
            expectedCostPerPiece: PrintCostCalculator::money($fullPlate->final / $input->piecesPlanned),
            costPerGoodPiece: $piecesOk > 0 ? PrintCostCalculator::money($costs->final / $piecesOk) : null,
            lossCost: $lossCost,
            lostFilamentCost: PrintCostCalculator::money($lost / 1000 * $costs->filamentPriceKg),
        );
    }

    public function forPrintJob(PrintJob $job, CostParameters $parameters): PrintJobResult
    {
        return $this->calculate(PrintJobInput::fromPrintJob($job), $parameters);
    }

    private static function grams(float $value): float
    {
        return round(round($value, 8), 2);
    }
}
