<x-layouts.app title="Adjust stock">
    <x-stock-nav />
    <form method="POST" action="{{ route('stock.adjust.store') }}" class="card max-w-lg space-y-3">
        @csrf
        <x-field label="Product" name="product_id" :options="$products->mapWithKeys(fn ($product) => [$product->id => $product->name.' ('.$product->sku.')'])" placeholder="Choose…" required />
        <x-field label="Branch" name="branch_id" :options="$branches->pluck('name', 'id')" />
        <x-field label="Type" name="type" :options="collect($types)->mapWithKeys(fn ($type) => [$type->value => $type->label()])" />
        <x-field label="Quantity" name="quantity" type="number" step="0.001" min="0.001" required />
        <x-field label="Reason (e.g. expired, broken, count error)" name="reason" required />
        <button class="btn">Post adjustment</button>
    </form>
</x-layouts.app>
