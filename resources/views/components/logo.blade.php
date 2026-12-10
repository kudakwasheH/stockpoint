@props(['variant' => 'default', 'size' => 'md', 'tagline' => false])
@php
    [$mark, $name] = match ($size) {
        'sm' => ['size-8', 'text-lg'],
        'lg' => ['size-16', 'text-4xl'],
        default => ['size-10', 'text-2xl'],
    };
    /* "light" is the version for dark backgrounds. */
    [$stock, $point, $sub] = match ($variant) {
        'light' => ['text-white', 'text-brand-300', 'text-slate-300'],
        'mono' => ['text-black', 'text-black', 'text-black'],
        default => ['text-ink', 'text-brand-600', 'text-slate-600'],
    };
@endphp
<span {{ $attributes->class('inline-flex items-center gap-3') }}>
    <x-logo-mark :variant="$variant" :class="$mark" />
    <span class="flex flex-col text-left leading-none">
        <span class="font-display font-bold tracking-tight {{ $name }}"><span class="{{ $stock }}">Stock</span><span class="{{ $point }}">Point</span></span>
        @if ($tagline)
            <span class="mt-1.5 text-[0.65rem] font-semibold tracking-[0.28em] uppercase {{ $sub }}">POS &amp; Inventory</span>
        @endif
    </span>
</span>
