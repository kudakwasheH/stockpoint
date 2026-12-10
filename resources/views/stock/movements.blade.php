<x-layouts.app title="Stock ledger">
    <x-stock-nav />
    <form class="card grid gap-2 sm:grid-cols-3 xl:grid-cols-7">
        <input name="q" value="{{ request('q') }}" class="input" placeholder="Product or SKU">
        <select name="branch_id" class="input" aria-label="Branch"><option value="">All branches</option>@foreach ($branches as $branch)<option value="{{ $branch->id }}" @selected(request('branch_id') == $branch->id)>{{ $branch->name }}</option>@endforeach</select>
        <select name="type" class="input" aria-label="Type"><option value="">All types</option>@foreach ($types as $type)<option value="{{ $type->value }}" @selected(request('type') === $type->value)>{{ $type->label() }}</option>@endforeach</select>
        <select name="user_id" class="input" aria-label="Staff"><option value="">All staff</option>@foreach ($users as $user)<option value="{{ $user->id }}" @selected(request('user_id') == $user->id)>{{ $user->name }}</option>@endforeach</select>
        <input type="date" name="from" value="{{ request('from') }}" class="input" aria-label="From">
        <input type="date" name="to" value="{{ request('to') }}" class="input" aria-label="To">
        <button class="btn btn-secondary">Filter</button>
    </form>
    <x-table :paginator="$movements">
        <thead><tr><th>When</th><th>Product</th><th>Branch</th><th>Type</th><th class="num">Quantity</th><th class="num">Balance</th><th>By</th><th>Note</th></tr></thead>
        <tbody>
            @forelse ($movements as $movement)
                <tr>
                    <td class="whitespace-nowrap">{{ $movement->created_at->format('d M Y H:i') }}</td>
                    <td>{{ $movement->product->name }}</td>
                    <td>{{ $movement->branch->name }}</td>
                    <td>{{ $movement->type->label() }}</td>
                    <td @class(['num', 'text-red-700' => $movement->quantity < 0, 'text-green-700' => $movement->quantity > 0])>{{ $movement->quantity > 0 ? '+' : '' }}{{ \App\Support\Money::qty($movement->quantity) }}</td>
                    <td class="num">{{ \App\Support\Money::qty($movement->balance_after) }}</td>
                    <td>{{ $movement->user->name }}</td>
                    <td>{{ $movement->note }}</td>
                </tr>
            @empty
                <tr><td colspan="8">No movements.</td></tr>
            @endforelse
        </tbody>
    </x-table>
</x-layouts.app>
