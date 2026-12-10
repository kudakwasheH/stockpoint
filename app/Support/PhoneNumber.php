<?php

namespace App\Support;

/** Phone numbers are stored in international E.164 form, e.g. +263771234567. */
final class PhoneNumber
{
    /** Remove punctuation and turn a leading 00 into +. Anything else is left for validation to reject. */
    public static function normalize(mixed $value): ?string
    {
        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        /* "+263 (0) 77…" writes the domestic trunk zero, which is not dialled internationally. */
        $number = preg_replace('/[\s\-.()]/', '', str_replace('(0)', '', trim($value)));

        return str_starts_with($number, '00') ? '+'.substr($number, 2) : $number;
    }

    /** The part of a search term to match against stored numbers, so "077 123" finds +26377123…. */
    public static function searchTerm(string $term): string
    {
        if (! preg_match('/^\+?[\d\s\-.()]{3,}$/', trim($term))) {
            return $term;
        }

        return ltrim(preg_replace('/\D/', '', $term), '0') ?: $term;
    }
}
