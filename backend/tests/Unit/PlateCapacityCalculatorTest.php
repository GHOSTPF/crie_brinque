<?php

namespace Tests\Unit;

use App\Models\Printer;
use App\Services\PlateCapacityCalculator;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class PlateCapacityCalculatorTest extends TestCase
{
    private function printer(float $width, float $depth, float $height = 250, float $margin = 5): Printer
    {
        return new Printer([
            // Como vem do banco (decimal → string).
            'bed_width_mm' => (string) $width,
            'bed_depth_mm' => (string) $depth,
            'max_height_mm' => (string) $height,
            'edge_margin_mm' => (string) $margin,
        ]);
    }

    #[Test]
    public function fits_a_grid_of_pieces_on_the_plate(): void
    {
        // Área útil 246 × 246: ⌊251 / 65⌋ = 3 colunas, ⌊251 / 45⌋ = 5 linhas
        $capacity = (new PlateCapacityCalculator)->calculate($this->printer(256, 256), 60, 40, 30, 5);

        $this->assertSame(3, $capacity->columns);
        $this->assertSame(5, $capacity->rows);
        $this->assertSame(15, $capacity->pieces);
        $this->assertFalse($capacity->rotated);
        $this->assertSame(246.0, $capacity->usableWidthMm);
    }

    #[Test]
    public function rotates_the_piece_when_more_fit(): void
    {
        // Bandeja 300 × 200 (útil 290 × 190). Peça 180 × 90: normal 1 × 2, girada 3 × 1.
        $capacity = (new PlateCapacityCalculator)->calculate($this->printer(300, 200), 180, 90, 20, 5);

        $this->assertTrue($capacity->rotated);
        $this->assertSame(3, $capacity->pieces);
    }

    #[Test]
    public function piece_exactly_the_usable_size_fits_once(): void
    {
        $capacity = (new PlateCapacityCalculator)->calculate($this->printer(256, 256), 246, 246, 10, 5);

        $this->assertSame(1, $capacity->pieces);
    }

    #[Test]
    public function too_tall_or_too_wide_pieces_do_not_fit(): void
    {
        $calculator = new PlateCapacityCalculator;

        $tall = $calculator->calculate($this->printer(220, 220, 220), 50, 50, 221, 5);
        $this->assertFalse($tall->fitsHeight);
        $this->assertSame(0, $tall->pieces);

        $wide = $calculator->calculate($this->printer(220, 220), 300, 20, 10, 5);
        $this->assertSame(0, $wide->pieces);
    }
}
