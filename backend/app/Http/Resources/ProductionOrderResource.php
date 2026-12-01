<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProductionOrderResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'customer_order_id' => $this->customer_order_id,
            'product' => $this->product->only(['id', 'code', 'name']),
            'production_resource_id' => $this->production_resource_id,
            'resource' => $this->resource->resource->only(['id', 'code', 'name']),
            'priority' => $this->priority,
            'due_date' => $this->customerOrder?->due_date,
            'issued_at' => $this->issued_at,
            'planned_start' => $this->planned_start,
            'planned_end' => $this->planned_end,
            'completed_at' => $this->completed_at,
            'notes' => $this->notes,
            'position' => $this->position,
            'status' => $this->displayStatus(now('America/Sao_Paulo')->toDateString()),
            'open' => $this->isOpen(),
            'planned_quantity' => $this->planned_quantity,
            'produced_quantity' => $this->produced_quantity,
            'remaining_quantity' => max(0, $this->planned_quantity - $this->produced_quantity),
            'progress' => min(100, intdiv($this->produced_quantity * 100, $this->planned_quantity)),
            'version' => $this->version,
        ];
    }
}
