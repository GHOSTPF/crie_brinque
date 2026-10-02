<?php

namespace App\Services;

use App\Models\Printer;
use App\Support\PlateCapacity;

/**
 * Calcula quantas peças cabem na bandeja da impressora.
 *
 *   área útil = bandeja − 2 × margem da borda
 *   peças/eixo = ⌊(área útil + espaçamento) / (lado da peça + espaçamento)⌋
 *   total = colunas × linhas, testando a peça normal e girada 90°
 *
 * É um arranjo em grade de peças iguais (como o "arrange" do fatiador em
 * peças retangulares). Peças irregulares podem encaixar um pouco mais.
 */
class PlateCapacityCalculator
{
    public function calculate(
        Printer $printer,
        float $pieceWidthMm,
        float $pieceDepthMm,
        float $pieceHeightMm,
        float $spacingMm,
    ): PlateCapacity {
        $margin = (float) $printer->edge_margin_mm;
        $usableWidth = max(0.0, (float) $printer->bed_width_mm - 2 * $margin);
        $usableDepth = max(0.0, (float) $printer->bed_depth_mm - 2 * $margin);
        $fitsHeight = $pieceHeightMm <= (float) $printer->max_height_mm;

        $normal = [
            self::perAxis($usableWidth, $pieceWidthMm, $spacingMm),
            self::perAxis($usableDepth, $pieceDepthMm, $spacingMm),
        ];
        $rotated = [
            self::perAxis($usableWidth, $pieceDepthMm, $spacingMm),
            self::perAxis($usableDepth, $pieceWidthMm, $spacingMm),
        ];

        $useRotated = $rotated[0] * $rotated[1] > $normal[0] * $normal[1];
        [$columns, $rows] = $useRotated ? $rotated : $normal;

        if (! $fitsHeight) {
            $columns = $rows = 0;
        }

        $pieces = $columns * $rows;
        $usableArea = $usableWidth * $usableDepth;

        return new PlateCapacity(
            columns: $columns,
            rows: $rows,
            pieces: $pieces,
            rotated: $useRotated && $pieces > 0,
            fitsHeight: $fitsHeight,
            usableWidthMm: round($usableWidth, 2),
            usableDepthMm: round($usableDepth, 2),
            areaUsagePercent: $usableArea > 0
                ? round(min(100, $pieces * $pieceWidthMm * $pieceDepthMm / $usableArea * 100), 1)
                : 0.0,
        );
    }

    private static function perAxis(float $usable, float $piece, float $spacing): int
    {
        if ($piece <= 0 || $piece > $usable) {
            return 0;
        }

        // Pequena tolerância para não perder uma peça por ruído de ponto flutuante.
        return (int) floor(($usable + $spacing) / ($piece + $spacing) + 1e-9);
    }
}
