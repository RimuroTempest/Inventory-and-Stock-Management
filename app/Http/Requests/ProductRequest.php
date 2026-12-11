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

    /** Tidy whitespace so "Bottled  Water " and "Bottled Water" are recognised as the same product. */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'sku' => is_string($this->sku) ? trim($this->sku) : $this->sku,
            'name' => is_string($this->name) ? trim(preg_replace('/\s+/u', ' ', $this->name)) : $this->name,
        ]);
    }

    public function rules(): array
    {
        $creating = $this->isMethod('post');
        $id = $this->route('product')?->id;

        return [
            // When creating, ProductController checks for an existing SKU itself so it can offer
            // to merge stock. The database unique index remains the final safety net.
            'sku' => $creating
                ? ['required', 'string', 'max:50']
                : ['required', 'string', 'max:50', Rule::unique('products', 'sku')->ignore($id)],
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:1000'],
            'category_id' => ['required', 'exists:categories,id'],
            'supplier_id' => ['nullable', 'exists:suppliers,id'],
            'unit_price' => ['required', 'numeric', 'min:0', 'max:9999999999.99'],
            'cost_price' => ['required', 'numeric', 'min:0', 'max:9999999999.99'],
            'reorder_level' => ['required', 'integer', 'min:0', 'max:1000000'],
            'status' => ['required', 'in:active,inactive'],
            // Quantity can only be set when creating (as opening stock). After that, use Stock Transactions.
            'quantity' => $creating
                ? ['required', 'integer', 'min:0', 'max:1000000']
                : ['exclude'],
            // Only meaningful on create, used by the duplicate warning.
            'duplicate_action' => ['nullable', 'in:merge,create'],
        ];
    }
}
