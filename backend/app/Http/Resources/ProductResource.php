<?php

namespace App\Http\Resources;

use App\Enums\PriceType;
use App\Models\Product;
use App\Services\ProductService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Produto + custos calculados no backend e preços efetivos (informados ou
 * sugeridos a partir das margens globais).
 *
 * @mixin Product
 */
class ProductResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var Product $product */
        $product = $this->resource;

        $service = app(ProductService::class);
        $costs = $service->costs($product);

        return [
            'id' => $product->id,
            'name' => $product->name,
            'sku' => $product->sku,
            'category' => $product->category,
            'description' => $product->description,
            'photo_url' => ProductService::photoUrl($product),
            'material_id' => $product->material_id,
            'material' => $this->whenLoaded('material', fn () => $product->material ? [
                'id' => $product->material->id,
                'name' => $product->material->name,
                'color' => $product->material->color,
            ] : null),
            'color' => $product->color,
            'width_mm' => self::nullableFloat($product->width_mm),
            'height_mm' => self::nullableFloat($product->height_mm),
            'depth_mm' => self::nullableFloat($product->depth_mm),
            'weight_grams' => (float) $product->weight_grams,
            'print_time_minutes' => (int) $product->print_time_minutes,
            'parts_count' => (int) $product->parts_count,
            'infill_percent' => $product->infill_percent,
            'layer_height_mm' => self::nullableFloat($product->layer_height_mm),
            'age_range' => $product->age_range,
            'wholesale_price' => self::nullableFloat($product->wholesale_price),
            'retail_price' => self::nullableFloat($product->retail_price),
            'effective_wholesale_price' => $service->price($product, PriceType::Wholesale, $costs),
            'effective_retail_price' => $service->price($product, PriceType::Retail, $costs),
            'costs' => $costs->toArray(),
            'stock_quantity' => (int) $product->stock_quantity,
            'min_stock' => (int) $product->min_stock,
            'low_stock' => $product->isLowStock(),
            'active' => (bool) $product->active,
            'order_items_count' => $this->whenCounted('orderItems'),
            'created_at' => $product->created_at?->toIso8601String(),
            'updated_at' => $product->updated_at?->toIso8601String(),
        ];
    }

    private static function nullableFloat(mixed $value): ?float
    {
        return $value !== null ? (float) $value : null;
    }
}
