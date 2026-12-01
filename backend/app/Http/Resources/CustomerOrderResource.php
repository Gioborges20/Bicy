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
            'unplanned_quantity' => $this->resource->unplanned_quantity,
            'availability' => $this->resource->availability,
            'ordered_at' => $this->ordered_at,
            'due_date' => $this->due_date,
            'priority' => $this->priority,
            'status' => $this->resource->status,
            'open' => $this->isOpen(),
            'production_orders' => $this->productionOrders
                ->where('status', '!=', 'cancelada')
                ->map->only(['id', 'code'])
                ->values()->all(),
            'product' => $this->product->only(['id', 'code', 'name', 'min_lot']),
        ];
    }
}
