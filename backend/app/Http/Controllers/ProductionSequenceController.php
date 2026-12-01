<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateProductionSequenceRequest;
use App\Models\ProductionOrder;
use App\Services\ProductionPlanning;
use Illuminate\Http\JsonResponse;

class ProductionSequenceController extends Controller
{
    public function __invoke(UpdateProductionSequenceRequest $request, ProductionPlanning $planning): JsonResponse
    {
        $previous = array_map('intval', $request->validated('previous_order_ids'));
        $next = array_map('intval', $request->validated('order_ids'));

        $date = $request->validated('date');
        $line = $request->validated('production_line_id');
        $planning->change(function () use ($previous, $next, $date, $line) {
            $open = ProductionOrder::open()
                ->when($date, fn ($query) => $query->scheduledBetween($date, $date))
                ->when($line, fn ($query) => $query->whereRelation('product', 'production_line_id', $line))
                ->orderBy('position')->orderBy('id')->get();
            $current = $open->modelKeys();

            abort_if(
                $current !== $previous || count($next) !== count($current)
                    || array_diff($current, $next) !== [],
                409,
                'A fila de ordens abertas mudou. Consulte a sequência atual.',
            );

            $orders = $open->keyBy('id');
            $positions = $open->pluck('position')->all();
            foreach ($next as $index => $id) {
                $order = $orders[$id];
                $order->position = $positions[$index];

                if ($order->isDirty('position')) {
                    $order->version++;
                    $order->save();
                }
            }
        });

        return response()->json(['order_ids' => $next]);
    }
}
