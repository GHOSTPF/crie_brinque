<?php

namespace App\Support;

/**
 * Resultado do cálculo de custos de UMA unidade do projeto (valores em R$,
 * já arredondados para 2 casas decimais) e os parâmetros efetivamente aplicados.
 */
final readonly class CostBreakdown
{
    public function __construct(
        public float $filament,
        public float $printing,
        public float $energy,
        public float $maintenance,
        public float $final,
        public float $wholesale,
        public float $retail,
        public float $filamentPriceKg,
        public float $wholesaleProfitMargin,
        public float $retailProfitMargin,
    ) {}

    /**
     * Formato exposto pela API em "costs".
     *
     * @return array<string, float>
     */
    public function toArray(): array
    {
        return [
            'filament' => $this->filament,
            'printing' => $this->printing,
            'energy' => $this->energy,
            'maintenance' => $this->maintenance,
            'final' => $this->final,
            'wholesale' => $this->wholesale,
            'retail' => $this->retail,
        ];
    }

    /**
     * @return array<string, float>
     */
    public function appliedParameters(): array
    {
        return [
            'filament_price_kg' => $this->filamentPriceKg,
            'wholesale_profit_margin' => $this->wholesaleProfitMargin,
            'retail_profit_margin' => $this->retailProfitMargin,
        ];
    }
}
