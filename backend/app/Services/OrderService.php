<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\PriceType;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Casos de uso de pedidos.
 *
 * Integração com o estoque de brinquedos: ao ficar "Entregue" o pedido baixa
 * as quantidades dos produtos; ao sair de "Entregue" (reaberto ou cancelado)
 * elas voltam ao estoque. Editar itens de um pedido entregue movimenta apenas
 * a diferença.
 */
class OrderService
{
    public function __construct(
        private readonly ProductService $products,
        private readonly StockService $stock,
    ) {}

    /**
     * @param  array{search?: ?string, status?: ?string}  $filters
     * @return Collection<int, Order>
     */
    public function list(array $filters = []): Collection
    {
        return Order::query()
            ->with('items.product')
            ->search($filters['search'] ?? null)
            ->ofStatus($filters['status'] ?? null)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();
    }

    /**
     * @param  array<string, mixed>  $data  Campos do pedido + "items".
     */
    public function create(User $user, array $data): Order
    {
        return DB::transaction(function () use ($user, $data) {
            $order = new Order(Arr::except($data, 'items'));
            $order->user()->associate($user);
            $order->save();

            $this->replaceItems($order, $data['items']);
            $this->syncStock($order, [], $user);

            return $this->fresh($order);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Order $order, array $data, User $user): Order
    {
        return DB::transaction(function () use ($order, $data, $user) {
            $deducted = $this->deductedQuantities($order);

            $order->fill(Arr::except($data, 'items'))->save();

            $this->replaceItems($order, $data['items']);
            $this->syncStock($order, $deducted, $user);

            return $this->fresh($order);
        });
    }

    public function updateStatus(Order $order, OrderStatus $status, User $user): Order
    {
        return DB::transaction(function () use ($order, $status, $user) {
            $deducted = $this->deductedQuantities($order);

            $order->status = $status;
            $order->save();

            $this->syncStock($order, $deducted, $user);

            return $this->fresh($order);
        });
    }

    public function delete(Order $order): void
    {
        $order->delete();
    }

    /**
     * @param  list<array{product_id: int|string, quantity: int|string, unit_price?: float|int|string|null, notes?: ?string}>  $items
     */
    private function replaceItems(Order $order, array $items): void
    {
        $products = Product::query()
            ->with('material')
            ->whereIn('id', array_column($items, 'product_id'))
            ->get()
            ->keyBy('id');

        $order->items()->delete();

        foreach ($items as $item) {
            /** @var Product $product */
            $product = $products[(int) $item['product_id']];

            $unitPrice = isset($item['unit_price']) && $item['unit_price'] !== ''
                ? (float) $item['unit_price']
                : $this->products->price($product, $order->price_type ?? PriceType::Retail);

            $order->items()->create([
                'product_id' => $product->id,
                'quantity' => (int) $item['quantity'],
                'unit_price' => $unitPrice,
                'notes' => $item['notes'] ?? null,
            ]);
        }

        $order->unsetRelation('items');
    }

    /**
     * Quantidades que o pedido já retirou do estoque, por produto.
     *
     * @return array<int, int>
     */
    private function deductedQuantities(Order $order): array
    {
        if ($order->stock_deducted_at === null) {
            return [];
        }

        return $this->quantitiesByProduct($order);
    }

    /**
     * @return array<int, int>
     */
    private function quantitiesByProduct(Order $order): array
    {
        $quantities = [];

        foreach ($order->items()->get() as $item) {
            $quantities[$item->product_id] = ($quantities[$item->product_id] ?? 0) + $item->quantity;
        }

        return $quantities;
    }

    /**
     * Ajusta o estoque pela diferença entre o que já foi baixado e o que o
     * pedido deve ter baixado no status atual.
     *
     * @param  array<int, int>  $deducted
     */
    private function syncStock(Order $order, array $deducted, User $user): void
    {
        $shouldDeduct = $order->status === OrderStatus::Delivered;
        $target = $shouldDeduct ? $this->quantitiesByProduct($order) : [];

        $deltas = [];
        foreach (array_unique([...array_keys($deducted), ...array_keys($target)]) as $productId) {
            $delta = ($deducted[$productId] ?? 0) - ($target[$productId] ?? 0);
            if ($delta !== 0) {
                $deltas[$productId] = $delta;
            }
        }

        // Devoluções primeiro, para liberar saldo antes das novas baixas.
        arsort($deltas);

        $reason = match (true) {
            $deducted === [] => "Pedido #{$order->id} entregue",
            ! $shouldDeduct => "Pedido #{$order->id} {$this->statusVerb($order->status)}",
            default => "Pedido #{$order->id} alterado",
        };

        try {
            foreach ($deltas as $productId => $delta) {
                $this->stock->adjust(Product::query()->findOrFail($productId), $delta, $reason, $user, $order);
            }
        } catch (ValidationException $e) {
            throw ValidationException::withMessages(['items' => $e->errors()['quantity'] ?? $e->getMessage()]);
        }

        $order->stock_deducted_at = $shouldDeduct ? ($order->stock_deducted_at ?? now()) : null;
        $order->save();
    }

    private function statusVerb(OrderStatus $status): string
    {
        return $status === OrderStatus::Cancelled ? 'cancelado' : 'reaberto';
    }

    private function fresh(Order $order): Order
    {
        return $order->refresh()->load(['items.product', 'user']);
    }
}
