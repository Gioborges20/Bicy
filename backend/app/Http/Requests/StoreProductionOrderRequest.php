<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreProductionOrderRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            // Sem pedido, a ordem é para estoque e o produto precisa ser informado.
            'customer_order_id' => ['nullable', 'integer', 'exists:customer_orders,id'],
            'product_id' => ['required_without:customer_order_id', 'nullable', 'integer', 'exists:products,id'],
            'planned_quantity' => ['required', 'integer', 'min:1', 'max:100000'],
            'priority' => ['sometimes', 'required', Rule::in(['alta', 'normal', 'baixa'])],
            // Um recurso por etapa do roteiro; sem o campo, valem os do roteiro.
            'step_resource_ids' => ['sometimes', 'required', 'array', 'list'],
            'step_resource_ids.*' => ['required', 'integer', 'exists:production_resources,id'],
            // A emissão é hoje, e o início não pode ser anterior a ela.
            'planned_start' => ['required', 'date_format:Y-m-d', 'after_or_equal:'.now('America/Sao_Paulo')->toDateString()],
            'planned_end' => ['required', 'date_format:Y-m-d', 'after_or_equal:planned_start', 'before_or_equal:2100-12-31'],
        ];
    }
}
