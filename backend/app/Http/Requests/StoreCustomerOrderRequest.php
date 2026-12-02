<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCustomerOrderRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'customer' => ['required', 'string', 'max:120'],
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'quantity' => ['required', 'integer', 'min:1', 'max:100000'],
            // O pedido é recebido hoje, e a entrega não pode ser anterior a ele.
            'due_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:'.now('America/Sao_Paulo')->toDateString(), 'before_or_equal:2100-12-31'],
            'priority' => ['required', Rule::in(['alta', 'normal', 'baixa'])],
        ];
    }

    public function messages(): array
    {
        return [
            'customer.required' => 'Informe o cliente.',
            'customer.max' => 'O nome do cliente pode ter até 120 caracteres.',
            'product_id.required' => 'Selecione um produto.',
            'product_id.exists' => 'Produto não encontrado.',
            'quantity.required' => 'Informe a quantidade.',
            'quantity.integer' => 'A quantidade deve ser um número inteiro.',
            'quantity.min' => 'A quantidade deve ser maior que zero.',
            'quantity.max' => 'A quantidade pode ser no máximo 100000.',
            'due_date.required' => 'Informe a data de entrega.',
            'due_date.date_format' => 'Informe uma data de entrega válida.',
            'due_date.after_or_equal' => 'A data de entrega não pode ser anterior a hoje.',
            'due_date.before_or_equal' => 'Informe uma data de entrega válida.',
            'priority.required' => 'Selecione a prioridade.',
            'priority.in' => 'Selecione a prioridade.',
        ];
    }
}
