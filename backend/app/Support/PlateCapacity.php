<?php

namespace App\Support;

/**
 * Quantas peças iguais cabem em uma bandeja (arranjo em grade).
 */
final readonly class PlateCapacity
{
    public function __construct(
        public int $columns,
        public int $rows,
        public int $pieces,
        public bool $rotated,
        public bool $fitsHeight,
        public float $usableWidthMm,
        public float $usableDepthMm,
        public float $areaUsagePercent,
    ) {}

    /**
     * @return array<string, int|float|bool>
     */
    public function toArray(): array
    {
        return [
            'columns' => $this->columns,
            'rows' => $this->rows,
            'pieces' => $this->pieces,
            'rotated' => $this->rotated,
            'fits_height' => $this->fitsHeight,
            'usable_width_mm' => $this->usableWidthMm,
            'usable_depth_mm' => $this->usableDepthMm,
            'area_usage_percent' => $this->areaUsagePercent,
        ];
    }
}
