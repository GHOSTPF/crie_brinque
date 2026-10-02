<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class OrderTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        Sanctum::actingAs($this->user);
    }

    /**
     * @param  list<array<string, mixed>>  $items
     * @return array<string, mixed>
     */
    private function payload(array $items, array $overrides = []): array
    {
        return [
            'customer_name' => 'Maria Souza',
            'customer_phone' => '(11) 99999-0000',
            'customer_email' => 'maria@example.com',
            'price_type' => 'retail',
            'status' => 'pending',
            'due_date' => '2026-10-20',
            'discount' => 5,
            'shipping' => 15,
            'notes' => 'Embalar para presente',
            'items' => $items,
            ...$overrides,
        ];
    }

    public function test_creates_order_with_items_and_totals(): void
    {
        $dragon = Product::factory()->create(['retail_price' => 59.9, 'wholesale_price' => 39.9]);
        $octopus = Product::factory()->create(['retail_price' => 24.9, 'wholesale_price' => 15.9]);

        $this->postJson('/api/orders', $this->payload([
            ['product_id' => $dragon->id, 'quantity' => 2],
            ['product_id' => $octopus->id, 'quantity' => 3, 'unit_price' => 20, 'notes' => 'Cor rosa'],
        ]))
            ->assertCreated()
            ->assertJsonPath('data.customer_name', 'Maria Souza')
            ->assertJsonPath('data.status_label', 'Pendente')
            ->assertJsonPath('data.items.0.unit_price', 59.9)
            ->assertJsonPath('data.items.0.total', 119.8)
            ->assertJsonPath('data.items.1.unit_price', 20)
            ->assertJsonPath('data.items_count', 5)
            ->assertJsonPath('data.subtotal', 179.8)
            ->assertJsonPath('data.total', 189.8)
            ->assertJsonPath('data.created_by', $this->user->name);
    }

    public function test_wholesale_orders_use_wholesale_prices(): void
    {
        $product = Product::factory()->create(['retail_price' => 59.9, 'wholesale_price' => 39.9]);

        $this->postJson('/api/orders', $this->payload(
            [['product_id' => $product->id, 'quantity' => 10]],
            ['price_type' => 'wholesale', 'discount' => null, 'shipping' => null]
        ))
            ->assertCreated()
            ->assertJsonPath('data.items.0.unit_price', 39.9)
            ->assertJsonPath('data.total', 399);
    }

    public function test_validates_order(): void
    {
        $product = Product::factory()->create();

        $this->postJson('/api/orders', $this->payload([
            ['product_id' => $product->id, 'quantity' => 0],
            ['product_id' => $product->id, 'quantity' => 1],
        ], ['customer_name' => '', 'status' => 'shipped']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['customer_name', 'status', 'items.0.quantity', 'items.1.product_id']);

        $this->postJson('/api/orders', $this->payload([]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['items']);
    }

    public function test_delivering_order_deducts_stock_and_cancelling_restores_it(): void
    {
        $product = Product::factory()->withStock(10)->create(['retail_price' => 10]);

        $orderId = $this->postJson('/api/orders', $this->payload([
            ['product_id' => $product->id, 'quantity' => 4],
        ]))->assertCreated()->json('data.id');

        $this->assertSame(10, $product->refresh()->stock_quantity);

        $this->patchJson("/api/orders/{$orderId}/status", ['status' => 'delivered'])
            ->assertOk()
            ->assertJsonPath('data.stock_deducted', true)
            ->assertJsonPath('data.items.0.product.stock_quantity', 6);

        // Repetir o mesmo status não baixa de novo.
        $this->patchJson("/api/orders/{$orderId}/status", ['status' => 'delivered'])->assertOk();
        $this->assertSame(6, $product->refresh()->stock_quantity);

        $this->patchJson("/api/orders/{$orderId}/status", ['status' => 'cancelled'])
            ->assertOk()
            ->assertJsonPath('data.stock_deducted', false);

        $this->assertSame(10, $product->refresh()->stock_quantity);
        $this->assertDatabaseHas('stock_movements', ['order_id' => $orderId, 'quantity' => -4, 'reason' => "Pedido #{$orderId} entregue"]);
        $this->assertDatabaseHas('stock_movements', ['order_id' => $orderId, 'quantity' => 4, 'reason' => "Pedido #{$orderId} cancelado"]);
    }

    public function test_editing_delivered_order_moves_only_the_difference(): void
    {
        $product = Product::factory()->withStock(10)->create(['retail_price' => 10]);

        $orderId = $this->postJson('/api/orders', $this->payload(
            [['product_id' => $product->id, 'quantity' => 4]],
            ['status' => 'delivered']
        ))->assertCreated()->json('data.id');

        $this->assertSame(6, $product->refresh()->stock_quantity);

        $this->putJson("/api/orders/{$orderId}", $this->payload(
            [['product_id' => $product->id, 'quantity' => 7]],
            ['status' => 'delivered']
        ))->assertOk();

        $this->assertSame(3, $product->refresh()->stock_quantity);
        $this->assertDatabaseCount('stock_movements', 2);
    }

    public function test_cannot_deliver_without_enough_stock(): void
    {
        $product = Product::factory()->withStock(2)->create(['retail_price' => 10]);

        $orderId = $this->postJson('/api/orders', $this->payload([
            ['product_id' => $product->id, 'quantity' => 5],
        ]))->assertCreated()->json('data.id');

        $this->patchJson("/api/orders/{$orderId}/status", ['status' => 'delivered'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['items']);

        $this->assertSame(2, $product->refresh()->stock_quantity);
        $this->assertSame('pending', Order::query()->find($orderId)->status->value);
    }

    public function test_lists_and_filters_orders(): void
    {
        Order::factory()->create(['customer_name' => 'Ana', 'status' => 'pending']);
        Order::factory()->create(['customer_name' => 'Bruno', 'status' => 'ready']);
        Order::factory()->create(['customer_name' => 'Carla', 'status' => 'delivered']);

        $this->getJson('/api/orders')->assertOk()->assertJsonCount(3, 'data');
        $this->getJson('/api/orders?status=open')->assertOk()->assertJsonCount(2, 'data');
        $this->getJson('/api/orders?status=delivered')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.customer_name', 'Carla');
    }

    public function test_deletes_order_unless_stock_was_deducted(): void
    {
        $product = Product::factory()->withStock(5)->create(['retail_price' => 10]);

        $pendingId = $this->postJson('/api/orders', $this->payload([
            ['product_id' => $product->id, 'quantity' => 1],
        ]))->json('data.id');

        $deliveredId = $this->postJson('/api/orders', $this->payload(
            [['product_id' => $product->id, 'quantity' => 1]],
            ['status' => 'delivered']
        ))->json('data.id');

        $this->deleteJson("/api/orders/{$pendingId}")->assertOk();
        $this->deleteJson("/api/orders/{$deliveredId}")->assertStatus(409);

        $this->assertDatabaseMissing('orders', ['id' => $pendingId]);
        $this->assertDatabaseMissing('order_items', ['order_id' => $pendingId]);
        $this->assertDatabaseHas('orders', ['id' => $deliveredId]);
    }
}
