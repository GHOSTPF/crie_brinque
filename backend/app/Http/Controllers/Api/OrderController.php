<?php

namespace App\Http\Controllers\Api;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreOrderRequest;
use App\Http\Requests\UpdateOrderRequest;
use App\Http\Requests\UpdateOrderStatusRequest;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

class OrderController extends Controller
{
    public function __construct(private readonly OrderService $orders) {}

    /**
     * GET /api/orders?search=&status=
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'string', Rule::in(['all', 'open', ...OrderStatus::values()])],
        ]);

        return OrderResource::collection($this->orders->list($validated));
    }

    public function store(StoreOrderRequest $request): JsonResponse
    {
        $order = $this->orders->create($request->user(), $request->orderData());

        return (new OrderResource($order))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Order $order): OrderResource
    {
        return new OrderResource($order->load(['items.product', 'user']));
    }

    public function update(UpdateOrderRequest $request, Order $order): OrderResource
    {
        return new OrderResource($this->orders->update($order, $request->orderData(), $request->user()));
    }

    /**
     * PATCH /api/orders/{order}/status — troca rápida de status.
     */
    public function updateStatus(UpdateOrderStatusRequest $request, Order $order): OrderResource
    {
        return new OrderResource($this->orders->updateStatus($order, $request->status(), $request->user()));
    }

    /**
     * Pedidos que já baixaram o estoque precisam ser cancelados antes, para
     * que os brinquedos voltem ao estoque de forma rastreável.
     */
    public function destroy(Order $order): JsonResponse
    {
        if ($order->stock_deducted_at !== null) {
            return response()->json([
                'message' => 'Este pedido já baixou o estoque. Cancele-o antes de excluir.',
            ], 409);
        }

        $this->orders->delete($order);

        return response()->json(['message' => 'Pedido excluído com sucesso.']);
    }
}
