<x-layouts.app :title="$sale->number">
    @php($shop = auth()->user()->shop)
    <x-slot:actions><a class="btn btn-secondary" href="{{ route('sales.receipt', $sale) }}" target="_blank">Receipt</a></x-slot:actions>
    <p class="text-sm">{{ $sale->created_at->format('d M Y H:i') }} · {{ $sale->user->name }} · {{ $sale->branch->name }} {{ $sale->customer ? '· '.$sale->customer->name : '' }}</p>
    @if ($sale->isVoided())
        <p class="rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-800">Voided by {{ $sale->voidedBy->name }} on {{ $sale->voided_at->format('d M Y H:i') }}: {{ $sale->void_reason }}</p>
    @endif
    <x-table>
        <thead><tr><th>Item</th><th class="num">Qty</th><th class="num">Price</th><th class="num">Discount</th><th class="num">Tax</th><th class="num">Total</th></tr></thead>
        <tbody>
            @foreach ($sale->items as $item)
                <tr><td>{{ $item->name }}</td><td class="num">{{ \App\Support\Money::qty($item->quantity) }}</td><td class="num">{{ $shop->money($item->unit_price) }}</td><td class="num">{{ $shop->money($item->discount) }}</td><td class="num">{{ $shop->money($item->tax_amount) }}</td><td class="num">{{ $shop->money($item->line_total) }}</td></tr>
            @endforeach
        </tbody>
    </x-table>
    <div class="card max-w-sm space-y-1 text-sm">
        <p class="flex justify-between"><span>Total</span><strong>{{ $shop->money($sale->total) }}</strong></p>
        <p class="flex justify-between"><span>Tax {{ $sale->tax_inclusive ? '(included)' : '' }}</span><span>{{ $shop->money($sale->tax_total) }}</span></p>
        @foreach ($sale->payments as $payment)
            <p class="flex justify-between"><span>{{ $payment->method->label() }} {{ $payment->reference }}</span><span>{{ $shop->money($payment->amount) }}</span></p>
        @endforeach
        <p class="flex justify-between"><span>Change</span><span>{{ $shop->money($sale->change_due) }}</span></p>
    </div>
    @if (! $sale->isVoided() && auth()->user()->can('sales.void'))
        <form method="POST" action="{{ route('sales.void', $sale) }}" class="card flex max-w-lg items-end gap-3" onsubmit="return confirm('Void this sale?')">
            @csrf
            <div class="flex-1"><x-field label="Reason for voiding" name="reason" required /></div>
            <button class="btn btn-danger">Void sale</button>
        </form>
    @endif
</x-layouts.app>
