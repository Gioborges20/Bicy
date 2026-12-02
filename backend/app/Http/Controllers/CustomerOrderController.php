<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCustomerOrderRequest;
use App\Http\Resources\CustomerOrderResource;
use App\Models\CustomerOrder;
use App\Models\Product;
use App\Services\ProductionPlanning;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;

class CustomerOrderController extends Controller
{
    public function store(StoreCustomerOrderRequest $request, ProductionPlanning $planning): JsonResponse
    {
        $order = $planning->change(function () use ($request) {
            $data = $request->validated();

            if (! Product::findOrFail($data['product_id'])->active) {
                throw ValidationException::withMessages(['product_id' => 'Este produto está fora de linha.']);
            }

            return CustomerOrder::create([
                ...$data,
                'code' => CustomerOrder::nextCode(),
                'customer' => trim($data['customer']),
                'ordered_at' => now('America/Sao_Paulo')->toDateString(),
                'status' => 'pendente',
            ]);
        });

        return CustomerOrderResource::make($order->load(['product', 'productionOrders']))
            ->response()->setStatusCode(201);
    }
}
