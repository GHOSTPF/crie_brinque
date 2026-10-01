<?php

namespace Tests\Unit;

use App\Services\PrintCostCalculator;
use App\Support\CostInput;
use App\Support\CostParameters;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * Regra financeira — não depende de banco nem do framework.
 */
class PrintCostCalculatorTest extends TestCase
{
    private PrintCostCalculator $calculator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->calculator = new PrintCostCalculator;
    }

    private function parameters(array $overrides = []): CostParameters
    {
        return CostParameters::fromArray([
            'hourly_rate' => 10,
            'filament_price_kg' => 100,
            'electricity_price_kwh' => 0.95,
            'printer_power_watts' => 300,
            'maintenance_rate' => 10,
            'wholesale_profit_margin' => 30,
            'retail_profit_margin' => 60,
            ...$overrides,
        ]);
    }

    #[Test]
    public function it_calculates_filament_cost(): void
    {
        $result = $this->calculator->calculate(new CostInput(150, 120), $this->parameters());

        // (150 / 1000) × 100
        $this->assertSame(15.0, $result->filament);
    }

    #[Test]
    public function it_calculates_printing_cost(): void
    {
        $result = $this->calculator->calculate(new CostInput(150, 120), $this->parameters());

        // (120 / 60) × 10
        $this->assertSame(20.0, $result->printing);
    }

    #[Test]
    public function it_calculates_energy_cost(): void
    {
        $result = $this->calculator->calculate(new CostInput(150, 120), $this->parameters());

        // (300 / 1000) × (120 / 60) × 0,95 = 0,57
        $this->assertSame(0.57, $result->energy);
    }

    #[Test]
    public function it_calculates_maintenance_and_final_cost(): void
    {
        $result = $this->calculator->calculate(new CostInput(150, 120), $this->parameters());

        // (15 + 20 + 0,57) × 10% = 3,557 → 3,56
        $this->assertSame(3.56, $result->maintenance);
        // 15 + 20 + 0,57 + 3,56
        $this->assertSame(39.13, $result->final);
    }

    #[Test]
    public function it_calculates_wholesale_and_retail_prices(): void
    {
        $result = $this->calculator->calculate(new CostInput(150, 120), $this->parameters());

        // 39,13 × 1,30 = 50,869 → 50,87
        $this->assertSame(50.87, $result->wholesale);
        // 39,13 × 1,60 = 62,608 → 62,61
        $this->assertSame(62.61, $result->retail);
    }

    #[Test]
    public function it_matches_the_specification_example(): void
    {
        // Exemplo da especificação: impressora de 200 W.
        $result = $this->calculator->calculate(
            new CostInput(150, 120),
            $this->parameters(['printer_power_watts' => 200])
        );

        $this->assertSame([
            'filament' => 15.0,
            'printing' => 20.0,
            'energy' => 0.38,
            'maintenance' => 3.54,
            'final' => 38.92,
            'wholesale' => 50.6,
            'retail' => 62.27,
        ], $result->toArray());
    }

    #[Test]
    public function margin_examples_from_specification(): void
    {
        $this->assertSame(26.0, PrintCostCalculator::applyMargin(20.0, 30));
        $this->assertSame(32.0, PrintCostCalculator::applyMargin(20.0, 60));
    }

    #[Test]
    public function material_price_overrides_global_filament_price(): void
    {
        $result = $this->calculator->calculate(
            new CostInput(weightGrams: 200, printTimeMinutes: 60, materialPricePerKg: 250),
            $this->parameters()
        );

        // (200 / 1000) × 250
        $this->assertSame(50.0, $result->filament);
        $this->assertSame(250.0, $result->filamentPriceKg);
    }

    #[Test]
    public function project_margins_override_global_margins(): void
    {
        $result = $this->calculator->calculate(
            new CostInput(
                weightGrams: 100,
                printTimeMinutes: 60,
                wholesaleProfitMargin: 50,
                retailProfitMargin: 100,
            ),
            $this->parameters(['printer_power_watts' => 0, 'maintenance_rate' => 0])
        );

        // custo = 10 (filamento) + 10 (impressão) = 20
        $this->assertSame(20.0, $result->final);
        $this->assertSame(30.0, $result->wholesale);
        $this->assertSame(40.0, $result->retail);
        $this->assertSame(50.0, $result->wholesaleProfitMargin);
        $this->assertSame(100.0, $result->retailProfitMargin);
    }

    #[Test]
    public function final_cost_is_exactly_the_sum_of_rounded_components(): void
    {
        $result = $this->calculator->calculate(new CostInput(37.33, 47), $this->parameters([
            'electricity_price_kwh' => 0.8731,
            'printer_power_watts' => 275,
            'maintenance_rate' => 7.5,
        ]));

        $sumCents = (int) round($result->filament * 100)
            + (int) round($result->printing * 100)
            + (int) round($result->energy * 100)
            + (int) round($result->maintenance * 100);

        $this->assertSame($sumCents, (int) round($result->final * 100));
    }

    /**
     * @return array<string, array{float, float}>
     */
    public static function roundingCases(): array
    {
        return [
            'meio centavo arredonda para cima' => [2.675, 2.68],
            'ruído binário de 1.005' => [1.005, 1.01],
            'abaixo do meio' => [0.0049, 0.0],
            'valor inteiro' => [10.0, 10.0],
        ];
    }

    #[Test]
    #[DataProvider('roundingCases')]
    public function money_rounds_half_up_without_float_noise(float $value, float $expected): void
    {
        $this->assertSame($expected, PrintCostCalculator::money($value));
    }

    #[Test]
    public function zero_rates_produce_zero_costs(): void
    {
        $result = $this->calculator->calculate(new CostInput(100, 60), CostParameters::fromArray([
            'hourly_rate' => 0,
            'filament_price_kg' => 0,
            'electricity_price_kwh' => 0,
            'printer_power_watts' => 300,
            'maintenance_rate' => 0,
            'wholesale_profit_margin' => 30,
            'retail_profit_margin' => 60,
        ]));

        $this->assertSame(0.0, $result->final);
        $this->assertSame(0.0, $result->retail);
    }
}
