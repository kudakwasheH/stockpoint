<?php

namespace App\Http\Requests;

use App\Enums\PaymentMethod;
use App\Support\TenantRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CheckoutRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'token' => ['required', 'string', 'max:64'],
            'customer_id' => ['nullable', 'integer', TenantRule::exists('customers')],
            'items' => ['required', 'array', 'min:1', 'max:200'],
            'items.*.product_id' => ['required', 'integer', TenantRule::exists('products')->whereNull('deleted_at')],
            'items.*.quantity' => ['required', 'decimal:0,3', 'gt:0', 'max:100000'],
            'items.*.discount' => ['nullable', 'decimal:0,2', 'min:0', 'max:99999999'],
            'payments' => ['present', 'array', 'max:10'],
            'payments.*.method' => ['required', Rule::enum(PaymentMethod::class)],
            'payments.*.amount' => ['required', 'decimal:0,2', 'gt:0', 'max:99999999'],
            'payments.*.reference' => ['nullable', 'string', 'max:100'],
        ];
    }
}
