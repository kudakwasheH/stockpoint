<x-layouts.app title="Products">
    @php($shop = auth()->user()->shop)
    <x-slot:actions>@can('products.manage')<a class="btn" href="{{ route('products.create') }}">Add product</a>@endcan</x-slot:actions>
    <form class="flex flex-wrap gap-2">
        <input name="q" value="{{ request('q') }}" class="input max-w-xs" placeholder="Name, SKU or barcode">
        <select name="category_id" class="input max-w-xs" aria-label="Category">
            <option value="">All categories</option>
            @foreach ($categories as $category)<option value="{{ $category->id }}" @selected(request('category_id') == $category->id)>{{ $category->name }}</option>@endforeach
        </select>
        <button class="btn btn-secondary">Search</button>
    </form>
    <x-table :paginator="$products">
        <thead><tr><th>SKU</th><th>Name</th><th>Category</th><th class="num">Avg cost</th><th class="num">Price</th><th class="num">Tax %</th><th class="num">On hand</th><th></th></tr></thead>
        <tbody>
            @forelse ($products as $product)
                <tr>
                    <td class="font-mono text-xs">{{ $product->sku }}</td>
                    <td>{{ $product->name }} @unless ($product->is_active)<span class="badge badge-red">Inactive</span>@endunless</td>
                    <td>{{ $product->category?->name }}</td>
                    <td class="num">{{ $shop->money($product->avg_cost) }}</td>
                    <td class="num">{{ $shop->money($product->sell_price) }}</td>
                    <td class="num">{{ $product->tax_rate }}</td>
                    <td class="num">{{ $product->track_stock ? \App\Support\Money::qty($product->stock_levels_sum_quantity).' '.$product->unit : 'Not tracked' }}</td>
                    <td class="text-right whitespace-nowrap">
                        @can('products.manage')
                            <a class="btn btn-secondary btn-sm" href="{{ route('products.edit', $product) }}">Edit</a>
                            <form method="POST" action="{{ route('products.destroy', $product) }}" class="inline" onsubmit="return confirm('Delete this product?')">
                                @csrf @method('DELETE')<button class="btn btn-danger btn-sm">Delete</button>
                            </form>
                        @endcan
                    </td>
                </tr>
            @empty
                <tr><td colspan="8">No products found.</td></tr>
            @endforelse
        </tbody>
    </x-table>
</x-layouts.app>
