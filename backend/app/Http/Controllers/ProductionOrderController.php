<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreProductionOrderRequest;
use App\Http\Requests\UpdateProductionOrderRequest;
use App\Http\Resources\ProductionOrderResource;
use App\Models\CustomerOrder;
use App\Models\ProductionOrder;
use App\Services\ProductionPlanning;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;

class ProductionOrderController extends Controller
{
    public function store(StoreProductionOrderRequest $request, ProductionPlanning $planning): JsonResponse
    {
        $order = $planning->change(function () use ($request) {
            $customerOrder = CustomerOrder::findOrFail($request->validated('customer_order_id'));

            if ($customerOrder->productionOrder()->exists()) {
                throw ValidationException::withMessages([
                    'customer_order_id' => 'Este pedido já possui uma ordem de produção.',
                ]);
            }

            return $customerOrder->productionOrder()->create([
                ...$request->safe()->except('customer_order_id'),
                'planned_quantity' => $customerOrder->quantity,
                'produced_quantity' => 0,
                'position' => (int) ProductionOrder::max('position') + 1,
                'version' => 1,
            ]);
        });

        return ProductionOrderResource::make($order->load(['customerOrder.product', 'resource']))
            ->response()->setStatusCode(201);
    }

    public function update(UpdateProductionOrderRequest $request, int $id, ProductionPlanning $planning): ProductionOrderResource
    {
        $order = $planning->change(function () use ($request, $id) {
            $order = ProductionOrder::findOrFail($id);
            abort_if($order->version !== (int) $request->validated('version'), 409, 'A ordem foi alterada. Consulte a versão atual.');

            if ($request->validated('produced_quantity') > $order->planned_quantity) {
                throw ValidationException::withMessages([
                    'produced_quantity' => 'A quantidade produzida não pode exceder a quantidade planejada.',
                ]);
            }

            $order->fill($request->safe()->except('version'));

            if ($order->isDirty()) {
                $order->version++;
                $order->save();
            }

            return $order;
        });

        return ProductionOrderResource::make($order->load(['customerOrder.product', 'resource']));
    }
}
