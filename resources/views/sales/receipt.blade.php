<x-layouts.base :title="'Receipt '.$sale->number" class="!bg-white">
    <main class="mx-auto max-w-[80mm] p-3 font-mono text-xs">
        <div class="text-center">
            <p class="text-sm font-bold">{{ $shop->name }}</p>
            <p>{{ $sale->branch->name }} · {{ $shop->phone }}</p>
            <p>{{ $sale->number }} · {{ $sale->created_at->format('d/m/Y H:i') }}</p>
            <p>Served by {{ $sale->user->name }}</p>
            @if ($sale->customer)<p>Customer: {{ $sale->customer->name }}</p>@endif
            @if ($sale->isVoided())<p class="my-1 border-2 border-black font-bold">VOIDED</p>@endif
        </div>
        <table class="my-2 w-full border-y border-dashed border-black">
            @foreach ($sale->items as $item)
                <tr><td colspan="2">{{ $item->name }}</td></tr>
                <tr>
                    <td>{{ \App\Support\Money::qty($item->quantity) }} × {{ number_format((float) $item->unit_price, 2) }}@if ($item->discount > 0) less {{ number_format((float) $item->discount, 2) }}@endif</td>
                    <td class="text-right">{{ number_format((float) $item->line_total, 2) }}</td>
                </tr>
            @endforeach
        </table>
        <p class="flex justify-between text-sm font-bold"><span>TOTAL</span><span>{{ $shop->money($sale->total) }}</span></p>
        <p class="flex justify-between"><span>{{ $sale->tax_inclusive ? 'Includes tax' : 'Tax' }}</span><span>{{ number_format((float) $sale->tax_total, 2) }}</span></p>
        @foreach ($sale->payments as $payment)
            <p class="flex justify-between"><span>{{ $payment->method->label() }} {{ $payment->reference }}</span><span>{{ number_format((float) $payment->amount, 2) }}</span></p>
        @endforeach
        @if ($sale->change_due > 0)
            <p class="flex justify-between"><span>Tendered</span><span>{{ number_format((float) $sale->tendered, 2) }}</span></p>
            <p class="flex justify-between"><span>Change</span><span>{{ number_format((float) $sale->change_due, 2) }}</span></p>
        @endif
        <p class="mt-3 text-center">Thank you!</p>
        <div class="mt-3 flex justify-center border-t border-dashed border-black pt-3"><x-logo variant="mono" size="sm" /></div>
        <button type="button" class="btn mt-3 w-full print:hidden" onclick="window.print()" autofocus>Print</button>
    </main>
</x-layouts.base>
