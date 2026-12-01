<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreProductionOrderRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'customer_order_id' => ['required', 'integer', 'exists:customer_orders,id'],
            'production_resource_id' => ['required', 'integer', 'exists:production_resources,id'],
            'planned_start' => ['required', 'date_format:Y-m-d'],
            'planned_end' => ['required', 'date_format:Y-m-d', 'after_or_equal:planned_start'],
        ];
    }
}
