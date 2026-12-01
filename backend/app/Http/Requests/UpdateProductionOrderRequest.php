<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateProductionOrderRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'production_resource_id' => ['required', 'integer', 'exists:production_resources,id'],
            'planned_start' => ['required', 'date_format:Y-m-d'],
            'planned_end' => ['required', 'date_format:Y-m-d', 'after_or_equal:planned_start'],
            // Pode ficar abaixo (refugo) ou acima do planejado.
            'produced_quantity' => ['required', 'integer', 'min:0'],
            'conclude' => ['sometimes', 'boolean'],
            'version' => ['required', 'integer', 'min:1'],
        ];
    }
}
