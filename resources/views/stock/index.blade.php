<x-layouts.app title="Stock levels">
    <x-stock-nav />
    <form class="flex flex-wrap items-center gap-2">
        <input name="q" value="{{ request('q') }}" class="input max-w-xs" placeholder="Name, SKU or barcode">
        <select name="branch_id" class="input max-w-xs" aria-label="Branch">
            <option value="">All branches</option>
            @foreach ($branches as $branch)<option value="{{ $branch->id }}" @selected(request('branch_id') == $branch->id)>{{ $branch->name }}</option>@endforeach
        </select>
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="low" value="1" @checked(request('low'))> Low stock only</label>
        <button class="btn btn-secondary">Filter</button>
    </form>
    <x-table :paginator="$products">
        <thead>
            <tr>
                <th>SKU</th><th>Product</th>
                @foreach ($shownBranches as $branch)<th class="num">{{ $branch->name }}</th>@endforeach
                <th class="num">Reorder level</th><th></th>
            </tr>
        </thead>
        <tbody>
            @forelse ($products as $product)
                @php($total = $product->stockLevels->whereIn('branch_id', $shownBranches->pluck('id'))->sum('quantity'))
                <tr>
                    <td class="font-mono text-xs">{{ $product->sku }}</td>
                    <td>{{ $product->name }}</td>
                    @foreach ($shownBranches as $branch)
                        <td class="num">{{ \App\Support\Money::qty($product->stockLevels->firstWhere('branch_id', $branch->id)?->quantity) }}</td>
                    @endforeach
                    <td class="num">{{ \App\Support\Money::qty($product->reorder_level) }}</td>
                    <td>@if ($total <= 0)<span class="badge badge-red">Out of stock</span>@elseif ($total <= $product->reorder_level)<span class="badge badge-amber">Low</span>@endif</td>
                </tr>
            @empty
                <tr><td colspan="{{ 4 + $shownBranches->count() }}">No products found.</td></tr>
            @endforelse
        </tbody>
    </x-table>
</x-layouts.app>
