<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProductionOrderResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $complete = $this->produced_quantity >= $this->planned_quantity;

        return [
            'id' => $this->id,
            'code' => $this->code(),
            'customer_order_id' => $this->customer_order_id,
            'product' => $this->customerOrder->product->only(['id', 'code', 'name']),
            'production_resource_id' => $this->production_resource_id,
            'resource' => $this->resource->resource->only(['id', 'code', 'name']),
            'due_date' => $this->customerOrder->due_date,
            'planned_start' => $this->planned_start,
            'planned_end' => $this->planned_end,
            'position' => $this->position,
            'status' => $this->status(now('America/Sao_Paulo')->toDateString()),
            'planned_quantity' => $this->planned_quantity,
            'produced_quantity' => $this->produced_quantity,
            'remaining_quantity' => max(0, $this->planned_quantity - $this->produced_quantity),
            'progress' => $complete ? 100 : intdiv($this->produced_quantity * 100, $this->planned_quantity),
            'version' => $this->version,
        ];
    }
}
