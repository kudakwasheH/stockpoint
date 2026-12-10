<x-layouts.app :title="$order->number">
    @php($shop = auth()->user()->shop)
    <x-slot:actions>
        @if ($order->status->isOpen() && auth()->user()->can('purchases.manage'))
            <form method="POST" action="{{ route('purchases.cancel', $order) }}" onsubmit="return confirm('Cancel the outstanding quantities?')">
                @csrf<button class="btn btn-danger">Cancel order</button>
            </form>
        @endif
    </x-slot:actions>
    <p class="text-sm">{{ $order->supplier->name }} · into {{ $order->branch->name }} · raised by {{ $order->user->name }} on {{ $order->created_at->format('d M Y') }} · <span class="badge">{{ $order->status->label() }}</span></p>
    <form method="POST" action="{{ route('purchases.receive', $order) }}" class="space-y-3">
        @csrf
        @php($canReceive = $order->status->isOpen() && auth()->user()->can('purchases.receive'))
        <x-table>
            <thead><tr><th>Product</th><th class="num">Ordered</th><th class="num">Received</th><th class="num">Unit cost</th>@if ($canReceive)<th>Receive now</th>@endif</tr></thead>
            <tbody>
                @foreach ($order->items as $item)
                    <tr>
                        <td>{{ $item->product->name }}</td>
                        <td class="num">{{ \App\Support\Money::qty($item->quantity_ordered) }}</td>
                        <td class="num">{{ \App\Support\Money::qty($item->quantity_received) }}</td>
                        <td class="num">{{ $shop->money($item->unit_cost) }}</td>
                        @if ($canReceive)
                            <td><input type="number" step="0.001" min="0" max="{{ $item->remaining() }}" name="quantities[{{ $item->id }}]" value="{{ $item->remaining() }}" class="input max-w-32" aria-label="Receive {{ $item->product->name }}"></td>
                        @endif
                    </tr>
                @endforeach
            </tbody>
        </x-table>
        <p class="text-right text-sm">Order total <strong>{{ $shop->money($order->total) }}</strong></p>
        @if ($canReceive)<button class="btn">Receive goods</button>@endif
    </form>
</x-layouts.app>
