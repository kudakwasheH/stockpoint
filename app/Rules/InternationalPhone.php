<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** E.164: a plus sign, a country code and at most 15 digits in total. */
class InternationalPhone implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! preg_match('/^\+[1-9]\d{7,14}$/', $value)) {
            $fail('Enter the :attribute in international format with the country code, e.g. +263 77 123 4567.');
        }
    }
}
