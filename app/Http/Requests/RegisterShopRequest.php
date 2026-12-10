<?php

namespace App\Http\Requests;

use App\Rules\InternationalPhone;
use App\Support\PhoneNumber;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class RegisterShopRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge(['username' => strtolower(trim((string) $this->input('username'))), 'phone' => PhoneNumber::normalize($this->input('phone'))]);
    }

    public function rules(): array
    {
        return [
            'shop_name' => ['required', 'string', 'max:255'],
            'phone' => ['required', new InternationalPhone],
            'currency' => ['required', Rule::in(config('pos.currencies'))],
            'owner_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'username' => ['required', 'string', 'alpha_dash:ascii', 'min:3', 'max:50'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ];
    }
}
