<?php

namespace App\Http\Requests;

use App\Models\Branch;
use App\Support\TenantRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class ProductRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge([
            'barcode' => $this->filled('barcode') ? trim((string) $this->input('barcode')) : null,
            'track_stock' => $this->boolean('track_stock'),
            'is_active' => $this->boolean('is_active'),
        ]);
    }

    public function rules(): array
    {
        $product = $this->route('product');

        return [
            'name' => ['required', 'string', 'max:255'],
            'sku' => ['required', 'string', 'max:64', TenantRule::unique('products', 'sku')->ignore($product)],
            'barcode' => ['nullable', 'string', 'max:64', TenantRule::unique('products', 'barcode')->ignore($product)],
            'category_id' => ['nullable', 'integer', TenantRule::exists('categories')],
            'supplier_id' => ['nullable', 'integer', TenantRule::exists('suppliers')],
            'unit' => ['required', 'string', 'max:20'],
            'cost_price' => ['required', 'decimal:0,4', 'min:0', 'max:99999999'],
            'sell_price' => ['required', 'decimal:0,2', 'min:0', 'max:99999999'],
            'tax_rate' => ['required', 'decimal:0,2', 'min:0', 'max:100'],
            'reorder_level' => ['required', 'decimal:0,3', 'min:0', 'max:1000000'],
            'reorder_qty' => ['required', 'decimal:0,3', 'min:0', 'max:1000000'],
            'track_stock' => ['boolean'],
            'is_active' => ['boolean'],
            'opening' => ['nullable', 'array'],
            'opening.*' => ['nullable', 'decimal:0,3', 'min:0', 'max:1000000'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator): void {
            $branchIds = Branch::query()->pluck('id')->all();

            if (array_diff(array_keys((array) $this->input('opening', [])), $branchIds) !== []) {
                $validator->errors()->add('opening', 'Unknown branch.');
            }
        }];
    }
}
