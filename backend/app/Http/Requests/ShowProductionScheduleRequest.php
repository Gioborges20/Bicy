<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ShowProductionScheduleRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'month' => ['sometimes', 'required', 'date_format:Y-m'],
        ];
    }
}
