<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/** Date part expressions for MySQL/MariaDB, with SQLite equivalents for the test suite. */
final class SqlDate
{
    /** 0 = Monday … 6 = Sunday. */
    public static function weekday(string $column): string
    {
        return self::sqlite() ? "((CAST(strftime('%w', {$column}) AS INTEGER) + 6) % 7)" : "WEEKDAY({$column})";
    }

    public static function hour(string $column): string
    {
        return self::sqlite() ? "CAST(strftime('%H', {$column}) AS INTEGER)" : "HOUR({$column})";
    }

    public static function month(string $column): string
    {
        return self::sqlite() ? "strftime('%Y-%m', {$column})" : "DATE_FORMAT({$column}, '%Y-%m')";
    }

    private static function sqlite(): bool
    {
        return DB::connection()->getDriverName() === 'sqlite';
    }
}
