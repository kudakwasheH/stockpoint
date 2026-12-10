<x-layouts.app :title="$customer->name">
    @php($shop = auth()->user()->shop)
    <x-slot:actions><a class="btn btn-secondary" href="{{ route('customers.edit', $customer) }}">Edit</a></x-slot:actions>
    <p class="text-sm">Owes <strong>{{ $shop->money($customer->balance) }}</strong> · {{ $customer->phone }}</p>
    @if ($customer->balance > 0)
        <form method="POST" action="{{ route('customers.payment', $customer) }}" class="card flex flex-wrap items-end gap-3">
            @csrf
            <x-field label="Method" name="method" :options="collect($methods)->mapWithKeys(fn ($method) => [$method->value => $method->label()])" />
            <x-field label="Amount" name="amount" type="number" step="0.01" min="0.01" required />
            <x-field label="Reference" name="reference" />
            <button class="btn">Record payment</button>
        </form>
    @endif
    <div class="grid gap-4 xl:grid-cols-2">
        <x-table :paginator="$sales">
            <thead><tr><th>Sale</th><th>Date</th><th>Status</th><th class="num">Total</th></tr></thead>
            <tbody>
                @foreach ($sales as $sale)
                    <tr><td><a class="link" href="{{ route('sales.show', $sale) }}">{{ $sale->number }}</a></td><td>{{ $sale->created_at->format('d M Y') }}</td><td>{{ $sale->status }}</td><td class="num">{{ $shop->money($sale->total) }}</td></tr>
                @endforeach
            </tbody>
        </x-table>
        <x-table :paginator="$payments">
            <thead><tr><th>Payment</th><th>Method</th><th>Received by</th><th class="num">Amount</th></tr></thead>
            <tbody>
                @foreach ($payments as $payment)
                    <tr><td>{{ $payment->created_at->format('d M Y') }}</td><td>{{ $payment->method->label() }}</td><td>{{ $payment->user->name }}</td><td class="num">{{ $shop->money($payment->amount) }}</td></tr>
                @endforeach
            </tbody>
        </x-table>
    </div>
</x-layouts.app>
