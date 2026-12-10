<?php

namespace App\Support;

/**
 * Exact decimal helpers. Money is handled as integer cents, quantities as integer
 * thousandths, so no floating point value ever reaches a stored amount.
 */
final class Money
{
    public static function cents(string|int|float|null $amount): int
    {
        return self::scaled($amount, 2);
    }

    public static function milli(string|int|float|null $quantity): int
    {
        return self::scaled($quantity, 3);
    }

    /** Unit costs carry four decimals. */
    public static function cost(string|int|float|null $cost): int
    {
        return self::scaled($cost, 4);
    }

    public static function fromCents(int $cents): string
    {
        return bcdiv((string) $cents, '100', 2);
    }

    public static function fromMilli(int $milli): string
    {
        return bcdiv((string) $milli, '1000', 3);
    }

    /** a × b ÷ divisor, rounded half away from zero. */
    public static function mulDiv(int $a, int $b, int $divisor): int
    {
        $product = bcmul((string) $a, (string) $b);
        $half = bcdiv((string) $divisor, '2');
        $adjusted = bccomp($product, '0') < 0 ? bcsub($product, $half) : bcadd($product, $half);

        return (int) bcdiv($adjusted, (string) $divisor);
    }

    public static function format(string|int|float|null $amount, string $currency): string
    {
        return $currency.' '.number_format((float) $amount, 2);
    }

    /** Format a quantity without trailing zeros. */
    public static function qty(string|int|float|null $quantity): string
    {
        return rtrim(rtrim(number_format((float) $quantity, 3), '0'), '.');
    }

    private static function scaled(string|int|float|null $value, int $places): int
    {
        $value = is_float($value) ? sprintf('%.6F', $value) : trim((string) ($value ?? '0'));
        $value = $value === '' ? '0' : $value;
        $shifted = bcmul($value, bcpow('10', (string) $places), 4);
        $half = bccomp($shifted, '0', 4) < 0 ? '-0.5' : '0.5';

        return (int) bcadd($shifted, $half, 0);
    }
}
