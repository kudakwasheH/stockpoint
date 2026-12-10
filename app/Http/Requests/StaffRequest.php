<?php

namespace App\Http\Requests;

use App\Enums\Role;
use App\Rules\InternationalPhone;
use App\Support\PhoneNumber;
use App\Support\TenantRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StaffRequest extends FormRequest
{
    public function authorize(): bool
    {
        $target = $this->route('user');

        return $target === null || $this->user()->canManage($target);
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['username' => strtolower(trim((string) $this->input('username'))), 'phone' => PhoneNumber::normalize($this->input('phone'))]);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'alpha_dash:ascii', 'min:3', 'max:50', TenantRule::unique('users', 'username')->ignore($this->route('user'))],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', new InternationalPhone],
            'role' => ['required', Rule::enum(Role::class)->only($this->user()->role->manageableRoles())],
            'branch_id' => ['required', 'integer', TenantRule::exists('branches')],
        ];
    }
}
