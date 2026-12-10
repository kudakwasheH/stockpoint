<x-layouts.app :title="'Till shift · '.$till->user->name">
    @php($shop = auth()->user()->shop)
    <div class="card max-w-lg space-y-3">
        <dl class="grid grid-cols-2 gap-2 text-sm">
            <dt class="text-slate-500">Branch</dt><dd>{{ $till->branch->name }}</dd>
            <dt class="text-slate-500">Opened</dt><dd>{{ $till->opened_at->format('d M Y H:i') }}</dd>
            <dt class="text-slate-500">Opening float</dt><dd>{{ $shop->money($till->opening_float) }}</dd>
            <dt class="text-slate-500">Completed sales</dt><dd>{{ $salesCount }}</dd>
            @unless ($till->isOpen())
                <dt class="text-slate-500">Closed</dt><dd>{{ $till->closed_at->format('d M Y H:i') }}</dd>
                <dt class="text-slate-500">Expected cash</dt><dd>{{ $shop->money($till->expected_cash) }}</dd>
                <dt class="text-slate-500">Counted cash</dt><dd>{{ $shop->money($till->counted_cash) }}</dd>
                <dt class="text-slate-500">Variance</dt>
                <dd @class(['font-semibold', 'text-red-700' => $till->variance < 0])>{{ $shop->money($till->variance) }} {{ $till->variance < 0 ? '(short)' : ($till->variance > 0 ? '(over)' : '(balanced)') }}</dd>
                <dt class="text-slate-500">Notes</dt><dd>{{ $till->notes }}</dd>
            @endunless
        </dl>
        @if ($till->isOpen())
            <form method="POST" action="{{ route('register.close', $till) }}" class="space-y-3 border-t border-slate-200 pt-3">
                @csrf
                <p class="text-sm text-slate-600">Count all the cash in the drawer, including the float, and enter the figure. The expected amount is shown after you close.</p>
                <x-field label="Counted cash" name="counted_cash" type="number" step="0.01" min="0" required />
                <x-field label="Notes" name="notes" />
                <button class="btn">Close till</button>
            </form>
        @endif
    </div>
</x-layouts.app>
