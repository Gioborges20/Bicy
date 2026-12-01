<?php

namespace App\Services;

use App\Models\CustomerOrder;
use App\Models\Material;
use Illuminate\Support\Collection;

class MaterialRequirements
{
    public function calculate(Collection $orders, Collection $materials): array
    {
        $demand = [];

        foreach ($orders as $order) {
            /** @var CustomerOrder $order */
            $remaining = $order->remainingQuantity();

            foreach ($order->product->materials as $material) {
                $demand[$material->id] = ($demand[$material->id] ?? 0)
                    + $remaining * $material->pivot->quantity_per_unit;
            }
        }

        return $materials->map(function (Material $material) use ($demand) {
            $required = $demand[$material->id] ?? 0;
            $shortage = max(0, $required - $material->stock_quantity);

            return [
                'id' => $material->id,
                'code' => $material->code,
                'name' => $material->name,
                'required_quantity' => $required,
                'stock_quantity' => $material->stock_quantity,
                'shortage' => $shortage,
                'status' => $shortage > 0 ? 'Com falta' : 'Suficiente',
            ];
        })->all();
    }
}
