<x-layouts.app title="Shop settings">
    <form method="POST" action="{{ route('settings.update') }}" class="card max-w-lg space-y-3">
        @csrf
        @method('PUT')
        <x-field label="Shop name" name="name" :value="$shop->name" required />
        <x-field label="Phone" name="phone" type="tel" autocomplete="tel" placeholder="+263 77 123 4567" :value="$shop->phone" required />
        <x-field label="Currency" name="currency" :value="$shop->currency" :options="array_combine(config('pos.currencies'), config('pos.currencies'))" />
        <p class="text-xs text-slate-500">Changing currency relabels amounts; it does not convert them.</p>
        <label class="flex items-center gap-2 text-sm">
            <input type="checkbox" name="tax_inclusive" value="1" @checked($shop->tax_inclusive)> Shelf prices include tax
        </label>
        <button class="btn">Save</button>
    </form>
</x-layouts.app>
