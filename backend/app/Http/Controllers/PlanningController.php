<?php

namespace App\Http\Controllers;

use App\Http\Resources\CustomerOrderResource;
use App\Http\Resources\ProductionOrderResource;
use App\Models\CustomerOrder;
use App\Models\Material;
use App\Models\Product;
use App\Models\ProductionOrder;
use App\Models\ProductionResource;
use App\Services\MaterialRequirements;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PlanningController extends Controller
{
    public function __invoke(Request $request, MaterialRequirements $requirements): JsonResponse
    {
        $orders = CustomerOrder::open()->with(['product.materials', 'productionOrders'])
            ->orderBy('due_date')->orderBy('id')->get()
            ->filter(fn (CustomerOrder $order) => $order->remainingQuantity() > 0)
            ->values();
        $production = ProductionOrder::with(['product', 'customerOrder', 'resource'])
            ->orderBy('position')->orderBy('id')->get();

        return response()->json([
            'date' => now('America/Sao_Paulo')->toDateString(),
            'customer_orders' => CustomerOrderResource::collection($orders)->resolve($request),
            'production_orders' => ProductionOrderResource::collection($production)->resolve($request),
            'materials' => $requirements->calculate($orders, Material::orderBy('name')->get()),
            'resources' => ProductionResource::orderBy('name')->get(['id', 'code', 'name']),
            'products' => Product::where('active', true)->orderBy('name')->get(['id', 'code', 'name', 'min_lot']),
        ]);
    }
}
