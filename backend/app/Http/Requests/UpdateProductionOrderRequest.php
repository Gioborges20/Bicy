<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProductionOrderRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'priority' => ['sometimes', 'required', Rule::in(['alta', 'normal', 'baixa'])],
            'step_resource_ids' => ['sometimes', 'required', 'array', 'list'],
            'step_resource_ids.*' => ['required', 'integer', 'exists:production_resources,id'],
            'planned_start' => ['required', 'date_format:Y-m-d'],
            'planned_end' => ['required', 'date_format:Y-m-d', 'after_or_equal:planned_start', 'before_or_equal:2100-12-31'],
            // Pode ficar abaixo (refugo) ou acima do planejado.
            'produced_quantity' => ['required', 'integer', 'min:0', 'max:100000'],
            'action' => ['nullable', Rule::in(['release', 'conclude', 'cancel'])],
            'completed_at' => ['nullable', 'date_format:Y-m-d'],
            'notes' => ['sometimes', 'nullable', 'string', 'max:500'],
            'version' => ['required', 'integer', 'min:1'],
        ];
    }
}
