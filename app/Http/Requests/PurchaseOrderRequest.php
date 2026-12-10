<?php

namespace App\Http\Requests;

use App\Support\TenantRule;
use Illuminate\Foundation\Http\FormRequest;

class PurchaseOrderRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'branch_id' => ['required', 'integer', TenantRule::exists('branches')],
            'supplier_id' => ['required', 'integer', TenantRule::exists('suppliers')],
            'expected_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:500'],
            'items' => ['required', 'array', 'min:1', 'max:200'],
            'items.*.product_id' => ['required', 'integer', 'distinct', TenantRule::exists('products')->whereNull('deleted_at')],
            'items.*.quantity' => ['required', 'decimal:0,3', 'gt:0', 'max:1000000'],
            'items.*.unit_cost' => ['required', 'decimal:0,4', 'min:0', 'max:99999999'],
        ];
    }
}
