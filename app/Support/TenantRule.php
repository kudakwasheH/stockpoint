<?php

namespace App\Support;

use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;
use Illuminate\Validation\Rules\Unique;

/** `exists` and `unique` rules limited to the current shop. */
final class TenantRule
{
    public static function exists(string $table, string $column = 'id'): Exists
    {
        return Rule::exists($table, $column)->where('shop_id', auth()->user()->shop_id);
    }

    public static function unique(string $table, string $column): Unique
    {
        return Rule::unique($table, $column)->where('shop_id', auth()->user()->shop_id);
    }
}
