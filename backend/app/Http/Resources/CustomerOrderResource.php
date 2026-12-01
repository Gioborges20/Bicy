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
            'due_date' => $this->due_date,
            'production_order_id' => $this->productionOrder?->id,
            'product' => [
                'id' => $this->product->id,
                'code' => $this->product->code,
                'name' => $this->product->name,
                'materials' => $this->product->materials->map(fn ($material) => [
                    'id' => $material->id,
                    'code' => $material->code,
                    'name' => $material->name,
                    'quantity_per_unit' => $material->pivot->quantity_per_unit,
                ])->all(),
            ],
        ];
    }
}
