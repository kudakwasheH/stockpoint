@props(['label', 'name', 'type' => 'text', 'value' => null, 'options' => null, 'placeholder' => null])
@php
    $key = str_replace(['[', ']'], ['.', ''], $name);
    $current = $type === 'password' ? null : old($key, $value);
    $current = $current instanceof BackedEnum ? $current->value : $current;
@endphp
<label class="block text-sm">
    <span class="mb-1 block font-medium text-slate-700">{{ $label }}</span>
    @if ($options !== null)
        <select name="{{ $name }}" {{ $attributes->class('input') }}>
            @if ($placeholder !== null)
                <option value="">{{ $placeholder }}</option>
            @endif
            @foreach ($options as $optionValue => $optionLabel)
                <option value="{{ $optionValue }}" @selected((string) $current === (string) $optionValue)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    @else
        <input type="{{ $type }}" name="{{ $name }}" value="{{ $current }}" placeholder="{{ $placeholder }}" {{ $attributes->class('input') }}>
    @endif
    @error($key)
        <span class="mt-1 block text-xs text-red-700">{{ $message }}</span>
    @enderror
</label>
