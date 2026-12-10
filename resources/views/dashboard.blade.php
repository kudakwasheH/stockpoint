<x-layouts.app title="Dashboard">
    @php($shop = auth()->user()->shop)
    <div class="space-y-4" x-data="dashboard(@js(['url' => route('dashboard.data'), 'currency' => $shop->currency]))">
        {{-- One filter row scopes everything below it. --}}
        <div class="flex flex-wrap items-center gap-2">
            @foreach (['today' => 'Today', '7d' => '7 days', '30d' => '30 days', '90d' => '90 days', 'custom' => 'Custom'] as $value => $label)
                <button type="button" class="btn btn-sm" :class="preset !== '{{ $value }}' && 'btn-secondary'" x-on:click="preset = '{{ $value }}'; load()">{{ $label }}</button>
            @endforeach
            <template x-if="preset === 'custom'">
                <span class="flex gap-2">
                    <input type="date" class="input" x-model="from" x-on:change="load()" aria-label="From">
                    <input type="date" class="input" x-model="to" x-on:change="load()" aria-label="To">
                </span>
            </template>
            <select class="input ml-auto max-w-xs" x-model="branch" x-on:change="load()" aria-label="Branch">
                <option value="">All branches</option>
                @foreach ($branches as $branch)<option value="{{ $branch->id }}">{{ $branch->name }}</option>@endforeach
            </select>
        </div>
        <p x-show="loading" class="text-sm text-slate-500">Loading…</p>
        <p x-show="error" x-cloak x-text="error" role="alert" class="text-sm text-red-700"></p>

        <template x-if="data">
            <div class="space-y-3">
                {{-- Headline figures. For costs, discounts and voids a rise is the bad direction. --}}
                @php($better = ['revenue' => 1, 'net_revenue' => 1, 'gross_profit' => 1, 'margin' => 1, 'transactions' => 1, 'avg_basket' => 1, 'items_sold' => 1, 'cogs' => 0, 'tax' => 0, 'discounts' => -1, 'voids' => -1, 'void_value' => -1])
                @foreach ([
                    ['grid-cols-1 sm:grid-cols-2 xl:grid-cols-4', 'text-2xl sm:text-3xl', ['revenue' => 'Revenue', 'gross_profit' => 'Gross profit', 'margin' => 'Margin', 'transactions' => 'Transactions']],
                    ['grid-cols-2 sm:grid-cols-4 2xl:grid-cols-8', 'text-base', ['net_revenue' => 'Net revenue', 'cogs' => 'Cost of goods', 'avg_basket' => 'Average basket', 'items_sold' => 'Items sold', 'tax' => 'Tax', 'discounts' => 'Discounts', 'voids' => 'Voided sales', 'void_value' => 'Voided value']],
                ] as [$grid, $size, $figures])
                    <div class="grid gap-3 {{ $grid }}">
                        @foreach ($figures as $key => $label)
                            <div class="card !p-4">
                                <p class="text-xs font-medium text-slate-500">{{ $label }}</p>
                                <p class="mt-1 font-display font-bold break-words text-ink tabular-nums {{ $size }}" x-text="@if ($key === 'margin') `${data.kpis.margin.value}%` @elseif (in_array($key, ['transactions', 'items_sold', 'voids'])) data.kpis.{{ $key }}.value @else money(data.kpis.{{ $key }}.value) @endif"></p>
                                <span class="badge mt-2" x-show="data.kpis.{{ $key }}.change !== null" :class="trend(data.kpis.{{ $key }}.change, {{ $better[$key] }})"
                                    x-text="data.kpis.{{ $key }}.change === null ? '' : `${data.kpis.{{ $key }}.change >= 0 ? '▲' : '▼'} ${Math.abs(data.kpis.{{ $key }}.change)}%`" title="Compared with the previous period"></span>
                                <p class="mt-2 text-xs text-slate-400" x-show="data.kpis.{{ $key }}.change === null">No earlier figure</p>
                            </div>
                        @endforeach
                    </div>
                @endforeach
                <p class="text-xs text-slate-500">Percentages compare with the previous period of the same length.</p>
            </div>
        </template>

        <div class="grid gap-4 xl:grid-cols-2">
            @foreach (['daily' => 'Daily revenue and profit', 'monthly' => '12-month trend', 'categories' => 'Revenue by category', 'payments' => 'Payment methods', 'branches' => 'Branch comparison'] as $chart => $title)
                <section class="card">
                    <h2 class="mb-2 font-semibold">{{ $title }}</h2>
                    <div class="relative h-64"><canvas x-ref="{{ $chart }}" role="img" aria-label="{{ $title }}"></canvas></div>
                </section>
            @endforeach

            <section class="card overflow-x-auto">
                <h2 class="mb-2 font-semibold">Busiest hours (transactions)</h2>
                <template x-if="data">
                    <table class="w-full border-separate border-spacing-0.5 text-xs">
                        <tr><th></th><template x-for="hour in hours()" :key="hour"><th class="font-normal text-slate-500" x-text="hour"></th></template></tr>
                        <template x-for="(name, day) in days" :key="day">
                            <tr>
                                <th class="pr-1 text-right font-normal text-slate-500" x-text="name"></th>
                                <template x-for="hour in hours()" :key="hour"><td class="h-6 min-w-4 rounded" :style="shade(day, hour)" :title="describe(day, hour)" :aria-label="describe(day, hour)"></td></template>
                            </tr>
                        </template>
                    </table>
                </template>
            </section>
        </div>
        <p class="text-sm"><a class="link" href="{{ route('reports.index', 'daily') }}">See these figures as tables</a></p>

        <template x-if="data">
            <div class="grid gap-4 xl:grid-cols-2">
                <section class="card overflow-x-auto xl:order-first xl:col-span-2">
                    <div class="mb-2 flex items-center justify-between">
                        <h2 class="font-semibold">Top products</h2>
                        <select class="input w-auto" x-model="topBy" aria-label="Rank by"><option value="revenue">By revenue</option><option value="profit">By profit</option><option value="quantity">By quantity</option></select>
                    </div>
                    <table class="table">
                        <thead><tr><th>Product</th><th class="num">Qty</th><th class="num">Revenue</th><th class="num">Profit</th><th class="num">Margin</th></tr></thead>
                        <tbody><template x-for="row in data.top_products[topBy]" :key="row.product_id">
                            <tr><td x-text="row.name"></td><td class="num" x-text="row.quantity"></td><td class="num" x-text="money(row.revenue)"></td><td class="num" x-text="money(row.profit)"></td><td class="num" x-text="`${row.margin}%`"></td></tr>
                        </template></tbody>
                    </table>
                </section>

                <section class="card overflow-x-auto xl:order-first xl:col-span-2">
                    <h2 class="mb-2 font-semibold">Cashier performance</h2>
                    <table class="table">
                        <thead><tr><th>Cashier</th><th class="num">Sales</th><th class="num">Revenue</th><th class="num">Discount</th><th class="num">Voids</th><th class="num">Cash +/−</th><th>Signals</th></tr></thead>
                        <tbody><template x-for="row in data.cashiers" :key="row.user_id">
                            <tr><td x-text="row.name"></td><td class="num" x-text="row.transactions"></td><td class="num" x-text="money(row.revenue)"></td><td class="num" x-text="`${row.discount_rate}%`"></td><td class="num" x-text="`${row.voids} (${row.void_rate}%)`"></td><td class="num" x-text="money(row.cash_variance)"></td>
                                <td><span class="badge badge-amber !rounded-md" x-show="row.look_closer" x-text="`⚠ Look closer: ${row.look_closer}`"></span></td></tr>
                        </template></tbody>
                    </table>
                </section>

                <section class="card">
                    <h2 class="mb-2 font-semibold">Inventory now</h2>
                    <dl class="grid grid-cols-2 gap-2 text-sm">
                        <dt>Stock at cost</dt><dd class="num" x-text="money(data.inventory.cost)"></dd>
                        <dt>Stock at retail</dt><dd class="num" x-text="money(data.inventory.retail)"></dd>
                        <dt>Potential profit</dt><dd class="num" x-text="money(data.inventory.potential_profit)"></dd>
                        <dt>Out of stock</dt><dd class="num" x-text="data.inventory.out_of_stock"></dd>
                        <dt>Turnover (annualised)</dt><dd class="num" x-text="data.inventory.turnover ?? '—'"></dd>
                        <dt>Days of inventory</dt><dd class="num" x-text="data.inventory.days_inventory ?? '—'"></dd>
                    </dl>
                </section>

                <section class="card overflow-x-auto">
                    <h2 class="mb-2 font-semibold">Reorder now</h2>
                    <table class="table">
                        <thead><tr><th>Product</th><th class="num">On hand</th><th class="num">Order</th><th></th></tr></thead>
                        <tbody><template x-for="row in data.reorder" :key="row.product_id">
                            <tr><td x-text="row.name"></td><td class="num" x-text="row.on_hand"></td><td class="num" x-text="row.suggested_qty"></td><td><span class="badge badge-red" x-show="row.urgent">Urgent</span></td></tr>
                        </template></tbody>
                    </table>
                    <p class="mt-2 text-sm" x-show="!data.reorder.length">Nothing needs reordering.</p>
                </section>

                <section class="card overflow-x-auto xl:col-span-2">
                    <h2 class="mb-2 font-semibold">Staff activity</h2>
                    <table class="table">
                        <thead><tr><th>Person</th><th>Role</th><th class="num">Actions</th><th class="num">Sales</th><th class="num">Voids made</th><th>Last action</th></tr></thead>
                        <tbody><template x-for="row in data.activity" :key="row.name">
                            <tr><td x-text="row.name"></td><td x-text="row.role.replace('_', ' ')"></td><td class="num" x-text="row.actions"></td><td class="num" x-text="row.sales"></td><td class="num" x-text="row.voids"></td><td x-text="row.last_action"></td></tr>
                        </template></tbody>
                    </table>
                </section>
            </div>
        </template>
    </div>
</x-layouts.app>
