<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $id = $this->route('product')?->id;

        return [
            'sku' => ['required', 'string', 'max:50', Rule::unique('products', 'sku')->ignore($id)],
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:1000'],
            'category_id' => ['required', 'exists:categories,id'],
            'supplier_id' => ['nullable', 'exists:suppliers,id'],
            'unit_price' => ['required', 'numeric', 'min:0', 'max:9999999999.99'],
            'cost_price' => ['required', 'numeric', 'min:0', 'max:9999999999.99'],
            'reorder_level' => ['required', 'integer', 'min:0', 'max:1000000'],
            'status' => ['required', 'in:active,inactive'],
            // Quantity can only be set when creating (as opening stock). After that, use Stock Transactions.
            'quantity' => $this->isMethod('post')
                ? ['required', 'integer', 'min:0', 'max:1000000']
                : ['exclude'],
        ];
    }
}
