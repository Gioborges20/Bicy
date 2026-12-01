<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreProductionOrderRequest;
use App\Http\Requests\UpdateProductionOrderRequest;
use App\Http\Resources\ProductionOrderResource;
use App\Models\CustomerOrder;
use App\Models\Product;
use App\Models\ProductionOrder;
use App\Services\ProductionPlanning;
use App\Services\StockMovement;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;

class ProductionOrderController extends Controller
{
    public function store(StoreProductionOrderRequest $request, ProductionPlanning $planning): JsonResponse
    {
        $order = $planning->change(function () use ($request) {
            $data = $request->safe()->except('step_resource_ids');
            $customerOrder = isset($data['customer_order_id']) ? CustomerOrder::findOrFail($data['customer_order_id']) : null;

            if ($customerOrder && ! $customerOrder->isOpen()) {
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
                'steps' => $this->steps(ProductionOrder::stepsFromRoute($product), $request->validated('step_resource_ids')),
                'priority' => $data['priority'] ?? $customerOrder?->priority ?? 'normal',
                'issued_at' => now('America/Sao_Paulo')->toDateString(),
                'status' => 'planejada',
                'produced_quantity' => 0,
                'position' => (int) ProductionOrder::max('position') + 1,
                'version' => 1,
            ]);
        });

        return ProductionOrderResource::make($order->load(['product', 'customerOrder']))
            ->response()->setStatusCode(201);
    }

    public function update(UpdateProductionOrderRequest $request, int $id, ProductionPlanning $planning, StockMovement $stock): ProductionOrderResource
    {
        $order = $planning->change(function () use ($request, $id, $stock) {
            $order = ProductionOrder::with('product.materials')->findOrFail($id);
            abort_if($order->version !== (int) $request->validated('version'), 409, 'A ordem foi alterada. Consulte a versão atual.');

            if (! $order->isOpen()) {
                $this->reject('status', 'Ordens concluídas ou canceladas não podem ser alteradas.');
            }

            if ($order->issued_at !== null && $request->validated('planned_start') < $order->issued_at) {
                $this->reject('planned_start', 'O início previsto não pode ser anterior à emissão da ordem.');
            }

            $before = clone $order;
            $order->fill($request->safe()->only(['priority', 'planned_start', 'planned_end', 'produced_quantity', 'notes']));
            $order->steps = $this->steps($order->steps, $request->validated('step_resource_ids'));
            $this->applyAction($order, $request->validated('action'), $request->validated('completed_at'));

            if ($order->isDirty()) {
                $stock->apply($before, $order);
                $order->version++;
                $order->save();
                $order->customerOrder?->syncStatus();
            }

            return $order;
        });

        return ProductionOrderResource::make($order->load(['product', 'customerOrder']));
    }

    private function applyAction(ProductionOrder $order, ?string $action, ?string $completedAt): void
    {
        if ($action === 'release') {
            if ($order->status !== 'planejada' || $order->produced_quantity > 0) {
                $this->reject('action', 'Só uma ordem planejada, sem produção, pode ser liberada.');
            }

            $order->status = 'liberada';

            return;
        }

        // Com produção apontada, a ordem não pode continuar planejada ou liberada.
        if ($order->produced_quantity > 0) {
            $order->status = 'em_producao';
        }

        if ($action === 'cancel') {
            $order->status = 'cancelada';
        }

        if ($action === 'conclude') {
            if ($order->produced_quantity === 0) {
                $this->reject('produced_quantity', 'Informe a quantidade produzida para concluir a ordem.');
            }

            $today = now('America/Sao_Paulo')->toDateString();
            $completedAt ??= $today;

            if ($completedAt > $today || $completedAt < (string) $order->issued_at) {
                $this->reject('completed_at', 'A data de conclusão deve estar entre a emissão da ordem e hoje.');
            }

            $order->status = 'concluida';
            $order->completed_at = $completedAt;
        }
    }

    private function steps(array $steps, ?array $resourceIds): array
    {
        if ($resourceIds === null) {
            return $steps;
        }

        if (count($resourceIds) !== count($steps)) {
            $this->reject('step_resource_ids', 'Informe um recurso para cada etapa do roteiro.');
        }

        foreach ($resourceIds as $index => $resourceId) {
            $steps[$index]['resource_id'] = (int) $resourceId;
        }

        return $steps;
    }

    private function reject(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }
}
