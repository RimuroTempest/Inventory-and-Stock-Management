<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StockTransactionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'type' => ['required', 'in:in,out'],
            'product_id' => ['required', Rule::exists('products', 'id')->where('status', 'active')],
            'quantity' => ['required', 'integer', 'min:1', 'max:1000000'],
            'transacted_at' => ['required', 'date', 'before_or_equal:now'],
            'external_ref' => ['nullable', 'string', 'max:60'],
            'unit_cost' => ['nullable', 'numeric', 'min:0', 'max:9999999999.99'],
            'remarks' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'product_id.exists' => 'Choose an active product.',
            'transacted_at.before_or_equal' => 'The date cannot be in the future.',
        ];
    }
}
