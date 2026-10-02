<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Única porta de alteração do estoque de brinquedos: toda variação gera uma
 * movimentação com o saldo resultante, e o saldo nunca fica negativo.
 */
class StockService
{
    /**
     * @param  int  $quantity  Variação com sinal (+ entrada, − saída).
     *
     * @throws ValidationException quando a saída é maior que o saldo.
     */
    public function adjust(Product $product, int $quantity, string $reason, ?User $user = null, ?Order $order = null): StockMovement
    {
        return DB::transaction(function () use ($product, $quantity, $reason, $user, $order) {
            /** @var Product $locked */
            $locked = Product::query()->whereKey($product->id)->lockForUpdate()->firstOrFail();

            $balance = $locked->stock_quantity + $quantity;

            if ($balance < 0) {
                throw ValidationException::withMessages([
                    'quantity' => "Estoque insuficiente de \"{$locked->name}\": disponível {$locked->stock_quantity}, necessário ".abs($quantity).'.',
                ]);
            }

            $locked->stock_quantity = $balance;
            $locked->save();

            $product->stock_quantity = $balance;

            return StockMovement::query()->create([
                'product_id' => $locked->id,
                'order_id' => $order?->id,
                'user_id' => $user?->id,
                'quantity' => $quantity,
                'balance_after' => $balance,
                'reason' => $reason,
            ]);
        });
    }
}
