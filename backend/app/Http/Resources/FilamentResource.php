<?php

namespace App\Http\Resources;

use App\Models\Filament;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Filament
 */
class FilamentResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'brand' => $this->brand,
            'material_id' => $this->material_id,
            'material' => $this->whenLoaded('material', fn () => $this->material ? [
                'id' => $this->material->id,
                'name' => $this->material->name,
                'color' => $this->material->color,
            ] : null),
            'color_name' => $this->color_name,
            'color_hex' => $this->color_hex,
            'diameter_mm' => (float) $this->diameter_mm,
            'spool_weight_grams' => (float) $this->spool_weight_grams,
            'quantity' => (int) $this->quantity,
            'open_spool_grams' => (float) $this->open_spool_grams,
            'total_grams' => $this->totalGrams(),
            'min_quantity' => (int) $this->min_quantity,
            'low_stock' => $this->isLowStock(),
            'price_per_spool' => $this->price_per_spool !== null ? (float) $this->price_per_spool : null,
            'location' => $this->location,
            'notes' => $this->notes,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
