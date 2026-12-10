<x-layouts.app title="Purchase orders">
    <x-slot:actions>
        @can('purchases.manage')
            <a class="btn btn-secondary" href="{{ route('purchases.create', ['suggest' => 1]) }}">From reorder suggestions</a>
            <a class="btn" href="{{ route('purchases.create') }}">New order</a>
        @endcan
    </x-slot:actions>
    <form class="flex gap-2">
        <select name="status" class="input max-w-xs" aria-label="Status" onchange="this.form.submit()">
            <option value="">All statuses</option>
            @foreach ($statuses as $status)<option value="{{ $status->value }}" @selected(request('status') === $status->value)>{{ $status->label() }}</option>@endforeach
        </select>
    </form>
    <x-table :paginator="$orders">
        <thead><tr><th>Number</th><th>Date</th><th>Supplier</th><th>Branch</th><th>Raised by</th><th>Status</th><th class="num">Total</th></tr></thead>
        <tbody>
            @forelse ($orders as $order)
                <tr>
                    <td><a class="link" href="{{ route('purchases.show', $order) }}">{{ $order->number }}</a></td>
                    <td>{{ $order->created_at->format('d M Y') }}</td>
                    <td>{{ $order->supplier->name }}</td><td>{{ $order->branch->name }}</td><td>{{ $order->user->name }}</td>
                    <td><span class="badge">{{ $order->status->label() }}</span></td>
                    <td class="num">{{ auth()->user()->shop->money($order->total) }}</td>
                </tr>
            @empty
                <tr><td colspan="7">No purchase orders.</td></tr>
            @endforelse
        </tbody>
    </x-table>
</x-layouts.app>
