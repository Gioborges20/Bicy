<?php

namespace App\Http\Resources;

use App\Models\ProductionResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProductionOrderResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        // Carrega os recursos uma vez por requisição, e não uma vez por ordem.
        if (! $request->attributes->has('production_resources')) {
            $request->attributes->set('production_resources', ProductionResource::all()->keyBy('id'));
        }
        $resources = $request->attributes->get('production_resources');

        return [
            'id' => $this->id,
            'code' => $this->code,
            'customer_order_id' => $this->customer_order_id,
            'customer_order_code' => $this->customerOrder?->code,
            'product' => $this->product->only(['id', 'code', 'name', 'production_line_id']),
            'steps' => collect($this->steps)->map(fn (array $step) => [
                ...$step,
                'resource_name' => $resources[$step['resource_id']]->name,
            ])->all(),
            'priority' => $this->priority,
            'due_date' => $this->customerOrder?->due_date,
            'issued_at' => $this->issued_at,
            'planned_start' => $this->planned_start,
            'planned_end' => $this->planned_end,
            'completed_at' => $this->completed_at,
            'notes' => $this->notes,
            'position' => $this->position,
            'stored_status' => $this->resource->status,
            'status' => $this->displayStatus(now('America/Sao_Paulo')->toDateString()),
            'open' => $this->isOpen(),
            'late_forecast' => $this->isForecastLate(),
            'warnings' => $this->resource->warnings ?? [],
            'planned_quantity' => $this->planned_quantity,
            'produced_quantity' => $this->produced_quantity,
            'remaining_quantity' => $this->remainingQuantity(),
            'progress' => min(100, intdiv($this->produced_quantity * 100, $this->planned_quantity)),
            'version' => $this->version,
        ];
    }
}
