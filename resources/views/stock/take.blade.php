<x-layouts.app title="Stock take">
    <x-stock-nav />
    <form class="flex flex-wrap gap-2">
        <select name="branch_id" class="input max-w-xs" aria-label="Branch" onchange="this.form.submit()">
            @foreach ($branches as $branch)<option value="{{ $branch->id }}" @selected($branchId == $branch->id)>{{ $branch->name }}</option>@endforeach
        </select>
        <input name="q" value="{{ request('q') }}" class="input max-w-xs" placeholder="Name, SKU or barcode">
        <button class="btn btn-secondary">Find</button>
    </form>
    <form method="POST" action="{{ route('stock.take.store') }}" class="space-y-3">
        @csrf
        <input type="hidden" name="branch_id" value="{{ $branchId }}">
        <p class="text-sm text-slate-600">Enter what you counted. Leave blank to skip a product; the difference is posted to the ledger.</p>
        <x-table>
            <thead><tr><th>SKU</th><th>Product</th><th class="num">System</th><th>Counted</th></tr></thead>
            <tbody>
                @foreach ($products as $product)
                    <tr>
                        <td class="font-mono text-xs">{{ $product->sku }}</td>
                        <td>{{ $product->name }}</td>
                        <td class="num">{{ \App\Support\Money::qty($product->stockLevels->firstWhere('branch_id', $branchId)?->quantity) }}</td>
                        <td><input type="number" step="0.001" min="0" name="counts[{{ $product->id }}]" class="input max-w-32" aria-label="Counted {{ $product->name }}"></td>
                    </tr>
                @endforeach
            </tbody>
        </x-table>
        <x-field label="Note" name="note" />
        <button class="btn">Save stock take</button>
    </form>
    {{ $products->links() }}
</x-layouts.app>
