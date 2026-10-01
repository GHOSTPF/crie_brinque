<?php

namespace App\Services;

use App\Models\Project;
use App\Support\CostBreakdown;
use App\Support\CostInput;
use App\Support\CostParameters;

/**
 * Regra de negócio central (e única fonte oficial) do cálculo de custos e
 * preços. Não depende de banco de dados: recebe os dados do projeto e os
 * parâmetros globais e devolve o detalhamento por unidade.
 *
 * Fórmulas:
 *   filamento   = (peso_g / 1000) × preço_kg
 *   impressão   = (minutos / 60) × valor_hora
 *   energia     = (watts / 1000) × (minutos / 60) × preço_kwh
 *   manutenção  = (filamento + impressão + energia) × taxa / 100
 *   custo final = filamento + impressão + energia + manutenção
 *   atacado     = custo final × (1 + margem_atacado / 100)
 *   varejo      = custo final × (1 + margem_varejo / 100)
 *
 * Cada componente é arredondado para centavos (half-up) antes de compor os
 * totais, de forma que o custo final é exatamente a soma das parcelas
 * exibidas — igual a uma planilha conferida à mão.
 */
class PrintCostCalculator
{
    public function calculate(CostInput $input, CostParameters $parameters): CostBreakdown
    {
        $filamentPriceKg = $input->materialPricePerKg ?? $parameters->filamentPriceKg;
        $wholesaleMargin = $input->wholesaleProfitMargin ?? $parameters->wholesaleProfitMargin;
        $retailMargin = $input->retailProfitMargin ?? $parameters->retailProfitMargin;

        $hours = $input->printTimeMinutes / 60;

        $filament = self::money(($input->weightGrams / 1000) * $filamentPriceKg);
        $printing = self::money($hours * $parameters->hourlyRate);
        $energy = self::money(($parameters->printerPowerWatts / 1000) * $hours * $parameters->electricityPriceKwh);

        $subtotal = self::money($filament + $printing + $energy);
        $maintenance = self::money($subtotal * $parameters->maintenanceRate / 100);

        $final = self::money($subtotal + $maintenance);

        return new CostBreakdown(
            filament: $filament,
            printing: $printing,
            energy: $energy,
            maintenance: $maintenance,
            final: $final,
            wholesale: self::applyMargin($final, $wholesaleMargin),
            retail: self::applyMargin($final, $retailMargin),
            filamentPriceKg: $filamentPriceKg,
            wholesaleProfitMargin: $wholesaleMargin,
            retailProfitMargin: $retailMargin,
        );
    }

    public function forProject(Project $project, CostParameters $parameters): CostBreakdown
    {
        return $this->calculate(CostInput::fromProject($project), $parameters);
    }

    public static function applyMargin(float $cost, float $marginPercent): float
    {
        return self::money($cost * (1 + $marginPercent / 100));
    }

    /**
     * Arredonda para centavos. O arredondamento intermediário em 8 casas
     * elimina o ruído binário de ponto flutuante (ex.: 2.675 → 2.67499999…)
     * antes do arredondamento comercial (half-up) em 2 casas.
     */
    public static function money(float $value): float
    {
        return round(round($value, 8), 2, PHP_ROUND_HALF_UP);
    }
}
