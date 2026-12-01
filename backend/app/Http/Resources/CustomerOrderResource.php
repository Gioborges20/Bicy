<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CustomerOrderResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'customer' => $this->customer,
            'quantity' => $this->quantity,
            'remaining_quantity' => $this->remainingQuantity(),
            'ordered_at' => $this->ordered_at,
            'due_date' => $this->due_date,
            'priority' => $this->priority,
            'status' => $this->status,
            'production_orders' => $this->productionOrders
                ->where('status', '!=', 'cancelada')
                ->map->only(['id', 'code'])
                ->values()->all(),
            'product' => [
                'id' => $this->product->id,
                'code' => $this->product->code,
                'name' => $this->product->name,
                'min_lot' => $this->product->min_lot,
                'materials' => $this->product->materials->map(fn ($material) => [
                    'id' => $material->id,
                    'code' => $material->code,
                    'name' => $material->name,
                    'quantity_per_unit' => (float) $material->pivot->quantity_per_unit,
                ])->all(),
            ],
        ];
    }
}
