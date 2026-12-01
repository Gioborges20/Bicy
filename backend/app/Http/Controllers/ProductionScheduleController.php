<?php

namespace App\Http\Controllers;

use App\Http\Requests\ShowProductionScheduleRequest;
use App\Http\Resources\ProductionOrderResource;
use App\Models\ProductionOrder;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;

class ProductionScheduleController extends Controller
{
    public function __invoke(ShowProductionScheduleRequest $request): JsonResponse
    {
        $today = CarbonImmutable::now('America/Sao_Paulo');
        $month = $request->validated('month', $today->format('Y-m'));
        $start = CarbonImmutable::parse($month.'-01', 'America/Sao_Paulo');

        $orders = ProductionOrder::open()
            ->scheduledBetween($start->toDateString(), $start->endOfMonth()->toDateString())
            ->with(['product', 'customerOrder', 'resource'])
            ->orderBy('position')->orderBy('id')->get();

        return response()->json([
            'date' => $today->toDateString(),
            'month' => $month,
            'production_orders' => ProductionOrderResource::collection($orders)->resolve($request),
        ]);
    }
}
