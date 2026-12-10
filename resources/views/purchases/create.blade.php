<x-layouts.app title="New purchase order">
    <form class="card flex flex-wrap items-end gap-3">
        <input type="hidden" name="suggest" value="1">
        <x-field label="Supplier" name="supplier_id" :value="$supplierId" :options="$suppliers->pluck('name', 'id')" placeholder="Any supplier" />
        <x-field label="Branch" name="branch_id" :value="$branchId" :options="$branches->pluck('name', 'id')" placeholder="All branches" />
        <button class="btn btn-secondary">Fill from reorder suggestions</button>
    </form>

    <form method="POST" action="{{ route('purchases.store') }}" class="card space-y-3" x-data="orderLines(@js(array_values($lines)), @js($products->pluck('cost_price', 'id')))">
        @csrf
        <div class="grid gap-3 sm:grid-cols-3">
            <x-field label="Supplier" name="supplier_id" :value="$supplierId" :options="$suppliers->pluck('name', 'id')" placeholder="Choose…" required />
            <x-field label="Receive into" name="branch_id" :value="$branchId" :options="$branches->pluck('name', 'id')" />
            <x-field label="Expected date" name="expected_at" type="date" />
        </div>
        <template x-for="(line, index) in lines" :key="index">
            <div class="grid grid-cols-[1fr_7rem_8rem_auto] gap-2">
                <select class="input" :name="`items[${index}][product_id]`" x-model="line.product_id" x-on:change="fillCost(line)" required aria-label="Product">
                    <option value="">Choose a product…</option>
                    @foreach ($products as $product)<option value="{{ $product->id }}">{{ $product->name }} ({{ $product->sku }})</option>@endforeach
                </select>
                <input type="number" step="0.001" min="0.001" class="input" :name="`items[${index}][quantity]`" x-model="line.quantity" placeholder="Qty" required aria-label="Quantity">
                <input type="number" step="0.0001" min="0" class="input" :name="`items[${index}][unit_cost]`" x-model="line.unit_cost" placeholder="Unit cost" required aria-label="Unit cost">
                <button type="button" class="btn btn-secondary" x-on:click="lines.splice(index, 1)" x-bind:disabled="lines.length === 1" aria-label="Remove line">✕</button>
            </div>
        </template>
        <div class="flex items-center justify-between">
            <button type="button" class="btn btn-secondary btn-sm" x-on:click="add()">Add line</button>
            <p class="text-sm">Total <strong x-text="total()"></strong></p>
        </div>
        <x-field label="Notes" name="notes" />
        <button class="btn">Create order</button>
    </form>
</x-layouts.app>
