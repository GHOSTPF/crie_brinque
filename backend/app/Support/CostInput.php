<?php

namespace App\Support;

use App\Models\Product;
use App\Models\Project;

/**
 * Dados de um projeto (salvo ou em edição) necessários ao cálculo.
 *
 * Campos nulos significam "usar o parâmetro global":
 *  - materialPricePerKg nulo → filament_price_kg das configurações;
 *  - margens nulas → margens globais.
 */
final readonly class CostInput
{
    public function __construct(
        public float $weightGrams,
        public int $printTimeMinutes,
        public ?float $materialPricePerKg = null,
        public ?float $wholesaleProfitMargin = null,
        public ?float $retailProfitMargin = null,
    ) {}

    public static function fromProject(Project $project): self
    {
        $materialPrice = $project->material?->price_per_kg;

        return new self(
            weightGrams: (float) $project->weight_grams,
            printTimeMinutes: (int) $project->print_time_minutes,
            materialPricePerKg: $materialPrice !== null ? (float) $materialPrice : null,
            wholesaleProfitMargin: self::nullableFloat($project->wholesale_profit_margin),
            retailProfitMargin: self::nullableFloat($project->retail_profit_margin),
        );
    }

    /**
     * Produtos do catálogo usam sempre as margens globais para o preço sugerido.
     */
    public static function fromProduct(Product $product): self
    {
        $materialPrice = $product->material?->price_per_kg;

        return new self(
            weightGrams: (float) $product->weight_grams,
            printTimeMinutes: (int) $product->print_time_minutes,
            materialPricePerKg: $materialPrice !== null ? (float) $materialPrice : null,
        );
    }

    private static function nullableFloat(mixed $value): ?float
    {
        return $value === null || $value === '' ? null : (float) $value;
    }
}
