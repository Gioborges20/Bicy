<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreProductionOrderRequest;
use App\Http\Requests\UpdateProductionOrderRequest;
use App\Http\Resources\ProductionOrderResource;
use App\Models\CustomerOrder;
use App\Models\Product;
use App\Models\ProductionOrder;
use App\Services\ProductionPlanning;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;

class ProductionOrderController extends Controller
{
    public function store(StoreProductionOrderRequest $request, ProductionPlanning $planning): JsonResponse
    {
        $order = $planning->change(function () use ($request) {
            $data = $request->validated();
            $customerOrder = isset($data['customer_order_id']) ? CustomerOrder::findOrFail($data['customer_order_id']) : null;

            if ($customerOrder && ! in_array($customerOrder->status, ['pendente', 'em_producao'], true)) {
                $this->reject('customer_order_id', 'Pedidos atendidos ou cancelados não recebem novas ordens.');
            }

            // Com pedido, o produto é sempre o do pedido.
            $product = Product::findOrFail($customerOrder?->product_id ?? $data['product_id']);

            if (! $product->active) {
                $this->reject('product_id', 'Este produto está fora de linha.');
            }

            if ($data['planned_quantity'] < $product->min_lot) {
                $this->reject('planned_quantity', "O lote mínimo deste produto é {$product->min_lot}.");
            }

            return ProductionOrder::create([
                ...$data,
                'code' => ProductionOrder::nextCode(),
                'customer_order_id' => $customerOrder?->id,
                'product_id' => $product->id,
                'priority' => $data['priority'] ?? $customerOrder?->priority ?? 'normal',
                'issued_at' => now('America/Sao_Paulo')->toDateString(),
                'status' => 'planejada',
                'produced_quantity' => 0,
                'position' => (int) ProductionOrder::max('position') + 1,
                'version' => 1,
            ]);
        });

        return ProductionOrderResource::make($order->load(['product', 'customerOrder', 'resource']))
            ->response()->setStatusCode(201);
    }

    public function update(UpdateProductionOrderRequest $request, int $id, ProductionPlanning $planning): ProductionOrderResource
    {
        $order = $planning->change(function () use ($request, $id) {
            $order = ProductionOrder::findOrFail($id);
            abort_if($order->version !== (int) $request->validated('version'), 409, 'A ordem foi alterada. Consulte a versão atual.');

            if (! $order->isOpen()) {
                $this->reject('status', 'Ordens concluídas ou canceladas não podem ser alteradas.');
            }

            if ($order->issued_at !== null && $request->validated('planned_start') < $order->issued_at) {
                $this->reject('planned_start', 'O início previsto não pode ser anterior à emissão da ordem.');
            }

            $order->fill($request->safe()->except(['version', 'conclude']));

            if ($order->produced_quantity > 0) {
                $order->status = 'em_producao';
            }

            if ($request->boolean('conclude')) {
                if ($order->produced_quantity === 0) {
                    $this->reject('produced_quantity', 'Informe a quantidade produzida para concluir a ordem.');
                }

                $order->status = 'concluida';
                $order->completed_at = now('America/Sao_Paulo')->toDateString();
            }

            if ($order->isDirty()) {
                $order->version++;
                $order->save();
                $order->customerOrder?->syncStatus();
            }

            return $order;
        });

        return ProductionOrderResource::make($order->load(['product', 'customerOrder', 'resource']));
    }

    private function reject(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }
}
