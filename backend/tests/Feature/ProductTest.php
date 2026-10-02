<?php

namespace Tests\Feature;

use App\Models\Material;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ProductTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Sanctum::actingAs(User::factory()->create());
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return [
            'name' => 'Dragão articulado',
            'sku' => 'BRQ-0001',
            'category' => 'Articulados',
            'description' => 'Print-in-place',
            'material_id' => null,
            'color' => '#10B981',
            'width_mm' => 280,
            'height_mm' => 40,
            'depth_mm' => 60.5,
            'weight_grams' => 85,
            'print_time_minutes' => 330,
            'parts_count' => 1,
            'infill_percent' => 15,
            'layer_height_mm' => 0.2,
            'age_range' => '6+',
            'wholesale_price' => 39.9,
            'retail_price' => 59.9,
            'min_stock' => 5,
            'active' => true,
            ...$overrides,
        ];
    }

    public function test_creates_product_with_specifications(): void
    {
        $this->postJson('/api/products', $this->payload())
            ->assertCreated()
            ->assertJsonPath('data.name', 'Dragão articulado')
            ->assertJsonPath('data.depth_mm', 60.5)
            ->assertJsonPath('data.effective_retail_price', 59.9)
            ->assertJsonPath('data.stock_quantity', 0)
            ->assertJsonPath('data.low_stock', true)
            ->assertJsonPath('data.photo_url', null);
    }

    public function test_empty_prices_fall_back_to_suggested_prices(): void
    {
        $response = $this->postJson('/api/products', $this->payload(['retail_price' => '', 'wholesale_price' => null]))
            ->assertCreated();

        $this->assertSame(
            $response->json('data.costs.retail'),
            $response->json('data.effective_retail_price')
        );
        $this->assertGreaterThan(0, $response->json('data.effective_retail_price'));
    }

    public function test_stock_quantity_is_not_mass_assignable(): void
    {
        $this->postJson('/api/products', $this->payload(['stock_quantity' => 999]))
            ->assertCreated()
            ->assertJsonPath('data.stock_quantity', 0);
    }

    public function test_validates_product(): void
    {
        Product::factory()->create(['sku' => 'BRQ-0001']);

        $this->postJson('/api/products', $this->payload([
            'name' => '',
            'sku' => 'BRQ-0001',
            'weight_grams' => 0,
            'infill_percent' => 150,
            'color' => 'azul',
        ]))->assertUnprocessable()->assertJsonValidationErrors(['name', 'sku', 'weight_grams', 'infill_percent', 'color']);
    }

    public function test_updates_product_keeping_its_own_sku(): void
    {
        $product = Product::factory()->create(['sku' => 'BRQ-0001']);

        $this->putJson("/api/products/{$product->id}", $this->payload(['name' => 'Dragão v2']))
            ->assertOk()
            ->assertJsonPath('data.name', 'Dragão v2')
            ->assertJsonPath('data.sku', 'BRQ-0001');
    }

    public function test_lists_and_filters_products(): void
    {
        $material = Material::factory()->create();
        Product::factory()->for($material)->create(['name' => 'Polvo', 'category' => 'Articulados']);
        Product::factory()->for($material)->create(['name' => 'Carrinho', 'category' => 'Carrinhos']);
        Product::factory()->for($material)->inactive()->create(['name' => 'Antigo', 'category' => 'Carrinhos']);

        $this->getJson('/api/products')
            ->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonPath('data.0.name', 'Antigo')
            ->assertJsonPath('meta.categories', ['Articulados', 'Carrinhos']);

        $this->getJson('/api/products?active=1&category=Carrinhos')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Carrinho');
    }

    public function test_uploads_and_removes_photo(): void
    {
        Storage::fake('public');
        $product = Product::factory()->create();

        $response = $this->post("/api/products/{$product->id}/photo", [
            'photo' => UploadedFile::fake()->image('dragao.jpg', 600, 600),
        ], ['Accept' => 'application/json'])->assertOk();

        $path = $product->refresh()->photo_path;
        $this->assertNotNull($path);
        Storage::disk('public')->assertExists($path);
        $this->assertNotNull($response->json('data.photo_url'));

        $this->deleteJson("/api/products/{$product->id}/photo")
            ->assertOk()
            ->assertJsonPath('data.photo_url', null);

        Storage::disk('public')->assertMissing($path);
    }

    public function test_rejects_non_image_photo(): void
    {
        Storage::fake('public');
        $product = Product::factory()->create();

        $this->post("/api/products/{$product->id}/photo", [
            'photo' => UploadedFile::fake()->create('virus.pdf', 10, 'application/pdf'),
        ], ['Accept' => 'application/json'])->assertUnprocessable()->assertJsonValidationErrors(['photo']);
    }

    public function test_adjusts_stock_and_records_movements(): void
    {
        $product = Product::factory()->create();

        $this->postJson("/api/products/{$product->id}/stock", ['quantity' => 10, 'reason' => 'Produção'])
            ->assertOk()
            ->assertJsonPath('data.stock_quantity', 10);

        $this->postJson("/api/products/{$product->id}/stock", ['quantity' => -3])
            ->assertOk()
            ->assertJsonPath('data.stock_quantity', 7);

        $this->getJson("/api/products/{$product->id}/stock-movements")
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.quantity', -3)
            ->assertJsonPath('data.0.reason', 'Saída manual')
            ->assertJsonPath('data.0.balance_after', 7)
            ->assertJsonPath('data.1.reason', 'Produção');
    }

    public function test_stock_cannot_go_negative(): void
    {
        $product = Product::factory()->withStock(2)->create();

        $this->postJson("/api/products/{$product->id}/stock", ['quantity' => -5])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['quantity']);

        $this->assertSame(2, $product->refresh()->stock_quantity);
    }

    public function test_deletes_unused_product_and_its_photo(): void
    {
        Storage::fake('public');
        $product = Product::factory()->create();
        $this->post("/api/products/{$product->id}/photo", [
            'photo' => UploadedFile::fake()->image('p.png'),
        ], ['Accept' => 'application/json'])->assertOk();
        $path = $product->refresh()->photo_path;

        $this->deleteJson("/api/products/{$product->id}")->assertOk();

        $this->assertDatabaseMissing('products', ['id' => $product->id]);
        Storage::disk('public')->assertMissing($path);
    }

    public function test_cannot_delete_product_in_orders(): void
    {
        $product = Product::factory()->create();
        $order = Order::factory()->create();
        $order->items()->create(['product_id' => $product->id, 'quantity' => 1, 'unit_price' => 10]);

        $this->deleteJson("/api/products/{$product->id}")->assertStatus(409);

        $this->assertDatabaseHas('products', ['id' => $product->id]);
    }

    public function test_requires_authentication(): void
    {
        $this->app['auth']->forgetGuards();

        $this->getJson('/api/products')->assertUnauthorized();
    }
}
