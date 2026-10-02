<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\AdjustStockRequest;
use App\Http\Requests\ProductPhotoRequest;
use App\Http\Requests\StoreProductRequest;
use App\Http\Requests\UpdateProductRequest;
use App\Http\Resources\ProductResource;
use App\Http\Resources\StockMovementResource;
use App\Models\Product;
use App\Services\ProductService;
use App\Services\StockService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ProductController extends Controller
{
    public function __construct(
        private readonly ProductService $products,
        private readonly StockService $stock,
    ) {}

    /**
     * GET /api/products?search=&category=&active=1&low_stock=1
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'string', 'max:60'],
        ]);

        return ProductResource::collection($this->products->list([
            'search' => $request->query('search'),
            'category' => $request->query('category'),
            'active' => $request->boolean('active'),
            'low_stock' => $request->boolean('low_stock'),
        ]))->additional([
            'meta' => ['categories' => $this->products->categories()],
        ]);
    }

    public function store(StoreProductRequest $request): JsonResponse
    {
        return (new ProductResource($this->products->create($request->productData())))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Product $product): ProductResource
    {
        return new ProductResource($product->load('material')->loadCount('orderItems'));
    }

    public function update(UpdateProductRequest $request, Product $product): ProductResource
    {
        return new ProductResource($this->products->update($product, $request->productData()));
    }

    /**
     * Produtos presentes em pedidos não podem ser excluídos; sugerimos desativá-los.
     */
    public function destroy(Product $product): JsonResponse
    {
        $inUse = $product->orderItems()->distinct()->count('order_id');

        if ($inUse > 0) {
            return response()->json([
                'message' => "Este produto está em {$inUse} pedido(s). Desative-o em vez de excluir.",
            ], 409);
        }

        $this->products->delete($product);

        return response()->json(['message' => 'Produto excluído com sucesso.']);
    }

    /**
     * POST /api/products/{product}/photo (multipart, campo "photo").
     */
    public function uploadPhoto(ProductPhotoRequest $request, Product $product): ProductResource
    {
        return new ProductResource($this->products->updatePhoto($product, $request->file('photo')));
    }

    public function deletePhoto(Product $product): ProductResource
    {
        return new ProductResource($this->products->removePhoto($product));
    }

    /**
     * POST /api/products/{product}/stock — entrada (+) ou saída (−) manual.
     */
    public function adjustStock(AdjustStockRequest $request, Product $product): ProductResource
    {
        $this->stock->adjust($product, (int) $request->validated('quantity'), $request->reason(), $request->user());

        return new ProductResource($product->refresh()->load('material')->loadCount('orderItems'));
    }

    /**
     * GET /api/products/{product}/stock-movements — últimas 100 movimentações.
     */
    public function stockMovements(Product $product): AnonymousResourceCollection
    {
        return StockMovementResource::collection(
            $product->stockMovements()->with('user')->latest('id')->limit(100)->get()
        );
    }
}
