@props(['variant' => 'default'])
@php
    [$tile, $bar, $accent, $base] = match ($variant) {
        'light' => ['#ffffff', '#0f2a44', '#14b8a6', '#a7b1bf'],
        'mono' => ['#111111', '#ffffff', '#ffffff', '#999999'],
        default => ['#0f2a44', '#ffffff', '#14b8a6', '#8a99ad'],
    };
@endphp
<svg viewBox="0 0 112 112" aria-hidden="true" {{ $attributes->class('shrink-0') }}>
    <rect width="112" height="112" rx="26" fill="{{ $tile }}" />
    <rect x="23" y="57.5" width="16.5" height="29.5" rx="4.5" fill="{{ $bar }}" />
    <rect x="48" y="44" width="16.5" height="43" rx="4.5" fill="{{ $bar }}" />
    <rect x="73" y="25" width="16.5" height="62" rx="4.5" fill="{{ $accent }}" />
    <rect x="19" y="93" width="74" height="4.5" rx="2.25" fill="{{ $base }}" />
</svg>
