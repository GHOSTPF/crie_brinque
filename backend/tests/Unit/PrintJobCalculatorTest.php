<?php

namespace Tests\Unit;

use App\Models\PrintJob;
use App\Services\PrintCostCalculator;
use App\Services\PrintJobCalculator;
use App\Support\CostParameters;
use App\Support\PrintJobInput;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * Perdas e custos de bandejas — não depende de banco nem do framework.
 */
class PrintJobCalculatorTest extends TestCase
{
    private PrintJobCalculator $calculator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->calculator = new PrintJobCalculator(new PrintCostCalculator);
    }

    private function parameters(): CostParameters
    {
        return CostParameters::fromArray([
            'hourly_rate' => 10,
            'filament_price_kg' => 100,
            'electricity_price_kwh' => 0.95,
            'printer_power_watts' => 300,
            'maintenance_rate' => 10,
            'wholesale_profit_margin' => 30,
            'retail_profit_margin' => 60,
        ]);
    }

    #[Test]
    public function successful_plate_has_no_loss_and_uses_printer_power(): void
    {
        $result = $this->calculator->calculate(new PrintJobInput(
            piecesPlanned: 4,
            piecesOk: 4,
            gramsPerPiece: 25,
            printTimeMinutes: 240,
            printerPowerWatts: 100,
        ), $this->parameters());

        $this->assertSame(PrintJob::SUCCESS, $result->status);
        $this->assertSame(100.0, $result->totalGrams);
        $this->assertSame(0.0, $result->lostGrams);
        $this->assertSame(100.0, $result->efficiencyPercent);
        // filamento 10,00 + impressão 40,00 + energia (0,1 kW × 4 h × 0,95) 0,38 = 50,38; manutenção 5,04
        $this->assertSame(0.38, $result->costs->energy);
        $this->assertSame(55.42, $result->costs->final);
        $this->assertSame(13.86, $result->expectedCostPerPiece);
        $this->assertSame(13.86, $result->costPerGoodPiece);
        $this->assertSame(0.0, $result->lossCost);
    }

    #[Test]
    public function partial_plate_loses_the_failed_pieces(): void
    {
        $result = $this->calculator->calculate(new PrintJobInput(
            piecesPlanned: 4,
            piecesOk: 3,
            gramsPerPiece: 25,
            printTimeMinutes: 240,
            printerPowerWatts: 100,
        ), $this->parameters());

        $this->assertSame(PrintJob::PARTIAL, $result->status);
        $this->assertSame(75.0, $result->goodGrams);
        $this->assertSame(25.0, $result->failedGrams);
        $this->assertSame(25.0, $result->lostGrams);
        $this->assertSame(75.0, $result->efficiencyPercent);
        $this->assertSame(55.42, $result->costs->final);
        // 55,42 − 55,42 × 3/4
        $this->assertSame(13.86, $result->lossCost);
        $this->assertSame(18.47, $result->costPerGoodPiece);
        $this->assertSame(2.5, $result->lostFilamentCost);
    }

    #[Test]
    public function failed_plate_only_charges_what_was_printed(): void
    {
        $result = $this->calculator->calculate(new PrintJobInput(
            piecesPlanned: 4,
            piecesOk: 0,
            gramsPerPiece: 25,
            printTimeMinutes: 240,
            wasteGrams: 10,
            colorChanges: 2,
            purgeGramsPerChange: 1,
            progressPercent: 50,
            printerPowerWatts: 100,
        ), $this->parameters());

        $this->assertSame(PrintJob::FAILED, $result->status);
        $this->assertSame(50.0, $result->modelGrams);
        $this->assertSame(1.0, $result->purgeGrams);
        $this->assertSame(5.0, $result->wasteGrams);
        $this->assertSame(56.0, $result->totalGrams);
        $this->assertSame(56.0, $result->lostGrams);
        $this->assertSame(120, $result->minutesUsed);
        // 5,60 + 20,00 + 0,19 = 25,79; manutenção 2,58
        $this->assertSame(28.37, $result->costs->final);
        $this->assertSame(28.37, $result->lossCost);
        $this->assertNull($result->costPerGoodPiece);
        // Bandeja inteira: 112 g, 4 h → 56,74 / 4
        $this->assertSame(14.19, $result->expectedCostPerPiece);
    }

    #[Test]
    public function purge_and_waste_count_as_lost_even_on_success(): void
    {
        $result = $this->calculator->calculate(new PrintJobInput(
            piecesPlanned: 2,
            piecesOk: 2,
            gramsPerPiece: 40,
            printTimeMinutes: 60,
            wasteGrams: 4,
            colorChanges: 20,
            purgeGramsPerChange: 0.8,
        ), $this->parameters());

        $this->assertSame(16.0, $result->purgeGrams);
        $this->assertSame(100.0, $result->totalGrams);
        $this->assertSame(20.0, $result->lostGrams);
        $this->assertSame(80.0, $result->efficiencyPercent);
        $this->assertSame(0.0, $result->lossCost);
    }
}
