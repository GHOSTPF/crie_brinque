<?php

namespace App\Support;

/**
 * Resultado de uma bandeja: gramas aproveitadas × perdidas e custos (R$,
 * arredondados para centavos).
 */
final readonly class PrintJobResult
{
    public function __construct(
        public string $status,
        // Gramas
        public float $modelGrams,
        public float $purgeGrams,
        public float $wasteGrams,
        public float $totalGrams,
        public float $goodGrams,
        public float $failedGrams,
        public float $lostGrams,
        public float $efficiencyPercent,
        public int $minutesUsed,
        // Custos
        public CostBreakdown $costs,
        public float $expectedCostPerPiece,
        public ?float $costPerGoodPiece,
        public float $lossCost,
        public float $lostFilamentCost,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'status' => $this->status,
            'grams' => [
                'model' => $this->modelGrams,
                'purge' => $this->purgeGrams,
                'waste' => $this->wasteGrams,
                'total' => $this->totalGrams,
                'good' => $this->goodGrams,
                'failed' => $this->failedGrams,
                'lost' => $this->lostGrams,
            ],
            'efficiency_percent' => $this->efficiencyPercent,
            'minutes_used' => $this->minutesUsed,
            'costs' => [
                'filament' => $this->costs->filament,
                'printing' => $this->costs->printing,
                'energy' => $this->costs->energy,
                'maintenance' => $this->costs->maintenance,
                'total' => $this->costs->final,
                'expected_per_piece' => $this->expectedCostPerPiece,
                'per_good_piece' => $this->costPerGoodPiece,
                'loss' => $this->lossCost,
                'lost_filament' => $this->lostFilamentCost,
            ],
            'filament_price_kg' => $this->costs->filamentPriceKg,
        ];
    }
}
