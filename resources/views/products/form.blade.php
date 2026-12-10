<x-layouts.app :title="$product->exists ? 'Edit '.$product->name : 'Add product'">
    <form method="POST" action="{{ $product->exists ? route('products.update', $product) : route('products.store') }}" class="card max-w-3xl space-y-3">
        @csrf
        @if ($product->exists) @method('PUT') @endif
        <div class="grid gap-3 sm:grid-cols-2">
            <x-field label="Name" name="name" :value="$product->name" required autofocus />
            <x-field label="SKU" name="sku" :value="$product->sku" required />
            <x-field label="Barcode" name="barcode" :value="$product->barcode" />
            <x-field label="Unit" name="unit" :value="$product->unit" required />
            <x-field label="Category" name="category_id" :value="$product->category_id" :options="$categories->pluck('name', 'id')" placeholder="None" />
            <x-field label="Supplier" name="supplier_id" :value="$product->supplier_id" :options="$suppliers->pluck('name', 'id')" placeholder="None" />
            <x-field label="Cost price" name="cost_price" type="number" step="0.0001" min="0" :value="$product->cost_price" required />
            <x-field label="Selling price" name="sell_price" type="number" step="0.01" min="0" :value="$product->sell_price" required />
            <x-field label="Tax rate %" name="tax_rate" type="number" step="0.01" min="0" max="100" :value="$product->tax_rate" required />
            <x-field label="Reorder level" name="reorder_level" type="number" step="0.001" min="0" :value="$product->reorder_level" required />
            <x-field label="Reorder quantity" name="reorder_qty" type="number" step="0.001" min="0" :value="$product->reorder_qty" required />
        </div>
        <div class="flex gap-6 text-sm">
            <label class="flex items-center gap-2"><input type="checkbox" name="track_stock" value="1" @checked(old('track_stock', $product->track_stock))> Track stock</label>
            <label class="flex items-center gap-2"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $product->is_active))> Available for sale</label>
        </div>
        @if (! $product->exists && auth()->user()->can('stock.adjust'))
            <fieldset class="grid gap-3 border-t border-slate-200 pt-3 sm:grid-cols-2">
                <legend class="text-sm font-semibold">Opening stock</legend>
                @foreach ($branches as $branch)
                    <x-field :label="$branch->name" name="opening[{{ $branch->id }}]" type="number" step="0.001" min="0" />
                @endforeach
            </fieldset>
        @endif
        <button class="btn">Save product</button>
    </form>
</x-layouts.app>
