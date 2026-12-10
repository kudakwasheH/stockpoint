<x-layouts.app title="Sales">
    @php($shop = auth()->user()->shop)
    <form class="card grid gap-2 sm:grid-cols-3 xl:grid-cols-6">
        <input name="q" value="{{ request('q') }}" class="input" placeholder="Sale number">
        <select name="status" class="input" aria-label="Status"><option value="">All statuses</option>@foreach (['completed', 'voided'] as $status)<option @selected(request('status') === $status)>{{ $status }}</option>@endforeach</select>
        @if ($users->isNotEmpty())
            <select name="user_id" class="input" aria-label="Cashier"><option value="">All staff</option>@foreach ($users as $user)<option value="{{ $user->id }}" @selected(request('user_id') == $user->id)>{{ $user->name }}</option>@endforeach</select>
        @endif
        <input type="date" name="from" value="{{ request('from') }}" class="input" aria-label="From">
        <input type="date" name="to" value="{{ request('to') }}" class="input" aria-label="To">
        <button class="btn btn-secondary">Filter</button>
    </form>
    <x-table :paginator="$sales">
        <thead><tr><th>Number</th><th>When</th><th>Cashier</th><th>Branch</th><th>Customer</th><th>Status</th><th class="num">Total</th></tr></thead>
        <tbody>
            @forelse ($sales as $sale)
                <tr>
                    <td><a class="link" href="{{ route('sales.show', $sale) }}">{{ $sale->number }}</a></td>
                    <td class="whitespace-nowrap">{{ $sale->created_at->format('d M Y H:i') }}</td>
                    <td>{{ $sale->user->name }}</td><td>{{ $sale->branch->name }}</td><td>{{ $sale->customer?->name }}</td>
                    <td><span @class(['badge', 'badge-green' => ! $sale->isVoided(), 'badge-red' => $sale->isVoided()])>{{ $sale->status }}</span></td>
                    <td class="num">{{ $shop->money($sale->total) }}</td>
                </tr>
            @empty
                <tr><td colspan="7">No sales found.</td></tr>
            @endforelse
        </tbody>
    </x-table>
</x-layouts.app>
