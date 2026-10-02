<?php

namespace App\Http\Resources;

use App\Models\Order;
use App\Models\OrderItem;
use App\Services\ProductService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Order
 */
class OrderResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var Order $order */
        $order = $this->resource;

        return [
            'id' => $order->id,
            'customer_name' => $order->customer_name,
            'customer_phone' => $order->customer_phone,
            'customer_email' => $order->customer_email,
            'price_type' => $order->price_type->value,
            'price_type_label' => $order->price_type->label(),
            'status' => $order->status->value,
            'status_label' => $order->status->label(),
            'due_date' => $order->due_date?->toDateString(),
            'discount' => (float) $order->discount,
            'shipping' => (float) $order->shipping,
            'notes' => $order->notes,
            'stock_deducted' => $order->stock_deducted_at !== null,
            'items' => $this->whenLoaded('items', fn () => $order->items->map(fn (OrderItem $item) => [
                'id' => $item->id,
                'product_id' => $item->product_id,
                'product' => $item->relationLoaded('product') ? [
                    'id' => $item->product->id,
                    'name' => $item->product->name,
                    'sku' => $item->product->sku,
                    'photo_url' => ProductService::photoUrl($item->product),
                    'stock_quantity' => (int) $item->product->stock_quantity,
                ] : null,
                'quantity' => $item->quantity,
                'unit_price' => (float) $item->unit_price,
                'total' => $item->total(),
                'notes' => $item->notes,
            ])->all()),
            'items_count' => $this->whenLoaded('items', fn () => (int) $order->items->sum('quantity')),
            'subtotal' => $this->whenLoaded('items', fn () => $order->subtotal()),
            'total' => $this->whenLoaded('items', fn () => $order->total()),
            'created_by' => $this->whenLoaded('user', fn () => $order->user?->name),
            'created_at' => $order->created_at?->toIso8601String(),
            'updated_at' => $order->updated_at?->toIso8601String(),
        ];
    }
}
