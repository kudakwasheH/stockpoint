<x-layouts.app title="Transfer between branches">
    <x-stock-nav />
    <form method="POST" action="{{ route('stock.transfer.store') }}" class="card max-w-lg space-y-3">
        @csrf
        <x-field label="Product" name="product_id" :options="$products->mapWithKeys(fn ($product) => [$product->id => $product->name.' ('.$product->sku.')'])" placeholder="Choose…" required />
        <x-field label="From" name="from_branch_id" :options="$branches->pluck('name', 'id')" />
        <x-field label="To" name="to_branch_id" :options="$branches->pluck('name', 'id')" :value="$branches->skip(1)->first()?->id" />
        <x-field label="Quantity" name="quantity" type="number" step="0.001" min="0.001" required />
        <x-field label="Note" name="note" />
        <button class="btn">Transfer</button>
    </form>
</x-layouts.app>
