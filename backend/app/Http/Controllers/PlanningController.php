<?php

namespace App\Http\Controllers;

use App\Http\Resources\CustomerOrderResource;
use App\Http\Resources\ProductionOrderResource;
use App\Models\CustomerOrder;
use App\Models\Material;
use App\Models\Product;
use App\Models\ProductionLine;
use App\Models\ProductionOrder;
use App\Models\ProductionResource;
use App\Services\MaterialRequirements;
use App\Services\ProductionRestrictions;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PlanningController extends Controller
{
    public function __invoke(Request $request, MaterialRequirements $requirements, ProductionRestrictions $restrictions): JsonResponse
    {
        $today = now('America/Sao_Paulo')->toDateString();
        $materials = Material::orderBy('name')->get()->keyBy('id');
        $resources = ProductionResource::orderBy('code')->get()->keyBy('id');
        $products = Product::with(['materials', 'routeSteps'])->orderBy('code')->get();
        $requests = CustomerOrder::with(['product.materials', 'productionOrders'])
            ->orderBy('due_date')->orderBy('id')->get();
        $production = ProductionOrder::with(['product.materials', 'customerOrder'])
            ->orderBy('position')->orderBy('id')->get();

        $warnings = $restrictions->warnings($production, $materials, $resources, $today);
        $production->each(fn (ProductionOrder $order) => $order->setAttribute('warnings', $warnings[$order->id] ?? []));
        $requests->each(function (CustomerOrder $order) use ($requirements, $materials) {
            $order->setAttribute('unplanned_quantity', $requirements->unplanned($order));
            $order->setAttribute('availability', $requirements->availability($order, $materials));
        });

        return response()->json([
            'date' => $today,
            'customer_orders' => CustomerOrderResource::collection($requests)->resolve($request),
            'production_orders' => ProductionOrderResource::collection($production)->resolve($request),
            'materials' => $requirements->calculate($requests, $production, $materials),
            'resources' => $resources->values()->map->only(['id', 'code', 'name', 'type', 'hours_per_day', 'status']),
            'production_lines' => ProductionLine::orderBy('code')->get(['id', 'code', 'name']),
            'products' => $products->map(fn (Product $product) => [
                ...$product->only(['id', 'code', 'name', 'unit', 'min_lot', 'active', 'production_line_id']),
                'materials' => $product->materials->map(fn (Material $material) => [
                    ...$material->only(['id', 'code', 'name', 'type', 'unit']),
                    'quantity_per_unit' => (float) $material->pivot->quantity_per_unit,
                    'loss_percent' => (float) $material->pivot->loss_percent,
                ])->all(),
                'route' => ProductionOrder::stepsFromRoute($product),
            ]),
        ]);
    }
}
