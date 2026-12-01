<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateProductionSequenceRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'date' => ['sometimes', 'required', 'date_format:Y-m-d'],
            'previous_order_ids' => ['present', 'array', 'list'],
            'previous_order_ids.*' => ['required', 'integer', 'min:1'],
            'order_ids' => ['present', 'array', 'list'],
            'order_ids.*' => ['required', 'integer', 'min:1'],
        ];
    }
}
