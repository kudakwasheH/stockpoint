<?php

namespace App\Services;

use App\Models\Shop;
use App\Support\SqlDate;
use Carbon\CarbonImmutable;
use Carbon\CarbonPeriod;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Read-only reporting for one shop and period. Every query names shop_id explicitly,
 * so the service behaves the same in requests, jobs and commands. Only completed
 * sales are counted unless a method says otherwise.
 */
class AnalyticsService
{
    private CarbonImmutable $from;

    private CarbonImmutable $to;

    public function __construct(private int $shopId, CarbonImmutable $from, CarbonImmutable $to, private ?int $branchId = null)
    {
        $this->from = $from->startOfDay();
        $this->to = $to->endOfDay();
    }

    /** @return array<string, array{value: float|int, change: ?float}> */
    public function kpis(): array
    {
        $days = $this->days();
        $current = $this->totals($this->from, $this->to);
        $previous = $this->totals($this->from->subDays($days), $this->from->subSecond());

        $kpis = [];

        foreach ($current as $key => $value) {
            $before = $previous[$key];
            $kpis[$key] = ['value' => $value, 'change' => $before == 0 ? null : round(($value - $before) / abs($before) * 100, 1)];
        }

        return $kpis;
    }

    /** @return list<array{date: string, revenue: float, profit: float}> */
    public function dailyTrend(): array
    {
        $rows = $this->completed()
            ->selectRaw('DATE(sales.created_at) as day, SUM(total) as revenue, SUM(total - tax_total - cost_total) as profit')
            ->groupBy('day')
            ->get()
            ->keyBy('day');

        $trend = [];

        foreach (CarbonPeriod::create($this->from, $this->to->startOfDay()) as $date) {
            $row = $rows->get($date->toDateString());
            $trend[] = ['date' => $date->toDateString(), 'revenue' => $this->round($row?->revenue), 'profit' => $this->round($row?->profit)];
        }

        return $trend;
    }

    /**
     * Twelve months ending with the period. Past days come from the summary table; today is read live.
     *
     * @return list<array{month: string, revenue: float, profit: float}>
     */
    public function monthlyTrend(): array
    {
        $start = $this->to->startOfMonth()->subMonths(11);
        $today = CarbonImmutable::today();
        $month = SqlDate::month('date');

        $totals = DB::table('daily_sales_summaries')
            ->where('shop_id', $this->shopId)
            ->when($this->branchId, fn (Builder $query) => $query->where('branch_id', $this->branchId))
            ->where('date', '>=', $start->toDateString())
            ->where('date', '<=', $this->to->toDateString())
            ->where('date', '<', $today->toDateString())
            ->selectRaw("{$month} as month, SUM(revenue) as revenue, SUM(gross_profit) as profit")
            ->groupByRaw($month)
            ->get()
            ->keyBy('month');

        $live = $this->to->lt($today) ? null : $this->completed($today, $today->endOfDay())
            ->selectRaw('SUM(total) as revenue, SUM(total - tax_total - cost_total) as profit')
            ->first();

        $trend = [];

        for ($date = $start; $date->lte($this->to); $date = $date->addMonth()) {
            $key = $date->format('Y-m');
            $isCurrent = $key === $today->format('Y-m');
            $row = $totals->get($key);
            $trend[] = [
                'month' => $key,
                'revenue' => $this->round((float) ($row?->revenue ?? 0) + (float) ($isCurrent ? $live?->revenue : 0)),
                'profit' => $this->round((float) ($row?->profit ?? 0) + (float) ($isCurrent ? $live?->profit : 0)),
            ];
        }

        return $trend;
    }

    /** @return list<array{weekday: int, hour: int, transactions: int, revenue: float}> */
    public function heatmap(): array
    {
        return $this->completed()
            ->selectRaw(SqlDate::weekday('sales.created_at').' as weekday, '.SqlDate::hour('sales.created_at').' as hour, COUNT(*) as transactions, SUM(total) as revenue')
            ->groupBy('weekday', 'hour')
            ->get()
            ->map(fn ($row): array => ['weekday' => (int) $row->weekday, 'hour' => (int) $row->hour, 'transactions' => (int) $row->transactions, 'revenue' => $this->round($row->revenue)])
            ->all();
    }

    /** @return list<array<string, mixed>> */
    public function topProducts(string $by = 'revenue', ?int $limit = 10): array
    {
        $order = match ($by) {
            'profit' => 'SUM(sale_items.net_amount) - SUM(sale_items.cost_total)',
            'quantity' => 'SUM(sale_items.quantity)',
            default => 'SUM(sale_items.line_total)',
        };

        return $this->itemsSold()
            ->selectRaw('sale_items.product_id, MAX(sale_items.sku) as sku, MAX(sale_items.name) as name, SUM(sale_items.quantity) as quantity, SUM(sale_items.line_total) as revenue, SUM(sale_items.net_amount) as net, SUM(sale_items.cost_total) as cost')
            ->groupBy('sale_items.product_id')
            ->orderByRaw("{$order} DESC")
            ->when($limit, fn (Builder $query) => $query->limit($limit))
            ->get()
            ->map(fn ($row): array => [
                'product_id' => (int) $row->product_id,
                'sku' => $row->sku,
                'name' => $row->name,
                'quantity' => round((float) $row->quantity, 3),
                'revenue' => $this->round($row->revenue),
                'profit' => $this->round($row->net - $row->cost),
                'margin' => $this->percent($row->net - $row->cost, $row->net),
            ])
            ->all();
    }

    /** @return list<array<string, mixed>> */
    public function categories(): array
    {
        return $this->itemsSold()
            ->join('products', 'products.id', '=', 'sale_items.product_id')
            ->leftJoin('categories', 'categories.id', '=', 'products.category_id')
            ->selectRaw("COALESCE(categories.name, 'Uncategorised') as category, SUM(sale_items.quantity) as quantity, SUM(sale_items.line_total) as revenue, SUM(sale_items.net_amount - sale_items.cost_total) as profit")
            ->groupBy('categories.id', 'categories.name')
            ->orderByDesc('revenue')
            ->get()
            ->map(fn ($row): array => ['category' => $row->category, 'quantity' => round((float) $row->quantity, 3), 'revenue' => $this->round($row->revenue), 'profit' => $this->round($row->profit)])
            ->all();
    }

    /** @return list<array{method: string, payments: int, amount: float}> */
    public function paymentMix(): array
    {
        return $this->completed()
            ->join('sale_payments', 'sale_payments.sale_id', '=', 'sales.id')
            ->selectRaw('sale_payments.method, COUNT(*) as payments, SUM(sale_payments.amount) as amount')
            ->groupBy('sale_payments.method')
            ->orderByDesc('amount')
            ->get()
            ->map(fn ($row): array => ['method' => $row->method, 'payments' => (int) $row->payments, 'amount' => $this->round($row->amount)])
            ->all();
    }

    /** @return list<array<string, mixed>> */
    public function branches(): array
    {
        return $this->completed()
            ->join('branches', 'branches.id', '=', 'sales.branch_id')
            ->selectRaw('branches.name as branch, COUNT(*) as transactions, SUM(total) as revenue, SUM(total - tax_total - cost_total) as profit')
            ->groupBy('branches.id', 'branches.name')
            ->orderByDesc('revenue')
            ->get()
            ->map(fn ($row): array => [
                'branch' => $row->branch,
                'transactions' => (int) $row->transactions,
                'revenue' => $this->round($row->revenue),
                'profit' => $this->round($row->profit),
                'avg_basket' => $this->round($row->revenue / max(1, $row->transactions)),
            ])
            ->all();
    }

    /**
     * Cashier performance with "look closer" signals. Voids count against the cashier who made the sale.
     *
     * @return list<array<string, mixed>>
     */
    public function cashiers(): array
    {
        $sales = $this->sales($this->from, $this->to)
            ->selectRaw("sales.user_id,
                SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as transactions,
                SUM(CASE WHEN status = 'completed' THEN total ELSE 0 END) as revenue,
                SUM(CASE WHEN status = 'completed' THEN subtotal ELSE 0 END) as gross,
                SUM(CASE WHEN status = 'completed' THEN discount_total ELSE 0 END) as discounts,
                SUM(CASE WHEN status = 'voided' THEN 1 ELSE 0 END) as voids")
            ->groupBy('sales.user_id')
            ->get()
            ->keyBy('user_id');

        $tills = DB::table('register_sessions')
            ->where('shop_id', $this->shopId)
            ->when($this->branchId, fn (Builder $query) => $query->where('branch_id', $this->branchId))
            ->where('status', 'closed')
            ->whereBetween('closed_at', [$this->from, $this->to])
            ->selectRaw('user_id, SUM(variance) as variance, SUM(CASE WHEN variance < 0 THEN 1 ELSE 0 END) as short_shifts')
            ->groupBy('user_id')
            ->get()
            ->keyBy('user_id');

        $names = DB::table('users')->where('shop_id', $this->shopId)->pluck('name', 'id');

        return $sales->keys()->merge($tills->keys())->unique()
            ->map(function (int|string $userId) use ($sales, $tills, $names): array {
                $sale = $sales->get($userId);
                $till = $tills->get($userId);
                $transactions = (int) ($sale->transactions ?? 0);
                $voids = (int) ($sale->voids ?? 0);
                $revenue = $this->round($sale?->revenue);
                $discountRate = $this->percent($sale?->discounts, $sale?->gross);
                $voidRate = $this->percent($voids, $transactions + $voids);
                $short = (int) ($till->short_shifts ?? 0);

                $flags = array_filter([
                    $discountRate > 5 ? 'High discounts' : null,
                    $voidRate > 3 ? 'High void rate' : null,
                    $short > 0 ? 'Cash shortage' : null,
                ]);

                return [
                    'user_id' => (int) $userId,
                    'name' => $names[$userId] ?? '?',
                    'transactions' => $transactions,
                    'revenue' => $revenue,
                    'avg_basket' => $this->round($revenue / max(1, $transactions)),
                    'discount_rate' => $discountRate,
                    'voids' => $voids,
                    'void_rate' => $voidRate,
                    'cash_variance' => $this->round($till?->variance),
                    'short_shifts' => $short,
                    'look_closer' => implode(', ', $flags),
                ];
            })
            ->sortByDesc('revenue')
            ->values()
            ->all();
    }

    /** @return list<array<string, mixed>> */
    public function staffActivity(): array
    {
        return DB::table('audit_logs')
            ->join('users', 'users.id', '=', 'audit_logs.user_id')
            ->where('audit_logs.shop_id', $this->shopId)
            ->whereBetween('audit_logs.created_at', [$this->from, $this->to])
            ->selectRaw("users.name, users.role, COUNT(*) as actions,
                SUM(CASE WHEN event = 'sale.completed' THEN 1 ELSE 0 END) as sales,
                SUM(CASE WHEN event = 'sale.voided' THEN 1 ELSE 0 END) as voids,
                MAX(audit_logs.created_at) as last_action")
            ->groupBy('users.id', 'users.name', 'users.role')
            ->orderByDesc('actions')
            ->get()
            ->map(fn ($row): array => ['name' => $row->name, 'role' => $row->role, 'actions' => (int) $row->actions, 'sales' => (int) $row->sales, 'voids' => (int) $row->voids, 'last_action' => $row->last_action])
            ->all();
    }

    /** @return array{cost: float, retail: float, potential_profit: float, out_of_stock: int} */
    public function valuation(): array
    {
        $inclusive = (bool) Shop::query()->whereKey($this->shopId)->value('tax_inclusive');
        $netPrice = $inclusive ? 'products.sell_price * 100.0 / (100 + products.tax_rate)' : 'products.sell_price';

        $row = $this->stockedProducts()
            ->selectRaw("SUM(COALESCE(stock.quantity, 0) * products.avg_cost) as cost,
                SUM(COALESCE(stock.quantity, 0) * products.sell_price) as retail,
                SUM(COALESCE(stock.quantity, 0) * {$netPrice}) as net_retail,
                SUM(CASE WHEN products.is_active = 1 AND COALESCE(stock.quantity, 0) <= 0 THEN 1 ELSE 0 END) as out_of_stock")
            ->first();

        return [
            'cost' => $this->round($row->cost),
            'retail' => $this->round($row->retail),
            'potential_profit' => $this->round((float) $row->net_retail - (float) $row->cost),
            'out_of_stock' => (int) $row->out_of_stock,
        ];
    }

    /**
     * What to buy now, from 30-day sales velocity, supplier lead time and safety stock.
     * Quantities already on open purchase orders are taken into account.
     *
     * @return list<array<string, mixed>>
     */
    public function reorderSuggestions(): array
    {
        $settings = config('pos.inventory');
        $since = CarbonImmutable::today()->subDays($settings['velocity_days'] - 1);

        $sold = $this->completed($since, CarbonImmutable::now()->endOfDay())
            ->join('sale_items', 'sale_items.sale_id', '=', 'sales.id')
            ->selectRaw('sale_items.product_id, SUM(sale_items.quantity) as quantity')
            ->groupBy('sale_items.product_id')
            ->pluck('quantity', 'product_id');

        $incoming = DB::table('purchase_order_items')
            ->join('purchase_orders', 'purchase_orders.id', '=', 'purchase_order_items.purchase_order_id')
            ->where('purchase_orders.shop_id', $this->shopId)
            ->when($this->branchId, fn (Builder $query) => $query->where('purchase_orders.branch_id', $this->branchId))
            ->whereIn('purchase_orders.status', ['ordered', 'partially_received'])
            ->selectRaw('product_id, SUM(quantity_ordered - quantity_received) as quantity')
            ->groupBy('product_id')
            ->pluck('quantity', 'product_id');

        $products = $this->stockedProducts()
            ->leftJoin('suppliers', 'suppliers.id', '=', 'products.supplier_id')
            ->where('products.is_active', true)
            ->select('products.id', 'products.sku', 'products.name', 'products.supplier_id', 'products.avg_cost', 'products.cost_price', 'products.reorder_level', 'products.reorder_qty', 'suppliers.name as supplier', 'suppliers.lead_time_days')
            ->selectRaw('COALESCE(stock.quantity, 0) as on_hand')
            ->get();

        $suggestions = [];

        foreach ($products as $product) {
            $velocity = (float) ($sold[$product->id] ?? 0) / $settings['velocity_days'];
            $onHand = (float) $product->on_hand;
            $onOrder = (float) ($incoming[$product->id] ?? 0);
            $lead = (int) ($product->lead_time_days ?? $settings['default_lead_time_days']);
            $reorderPoint = max((float) $product->reorder_level, $velocity * ($lead + $settings['safety_stock_days']));

            if (($velocity <= 0 && (float) $product->reorder_level <= 0) || $onHand + $onOrder > $reorderPoint) {
                continue;
            }

            $target = $velocity * ($lead + $settings['safety_stock_days'] + $settings['order_cover_days']);
            $quantity = (int) ceil(max((float) $product->reorder_qty, $target - $onHand - $onOrder));

            if ($quantity <= 0) {
                continue;
            }

            $daysOfCover = $velocity > 0 ? round(max(0, $onHand) / $velocity, 1) : null;

            $suggestions[] = [
                'product_id' => (int) $product->id,
                'supplier_id' => $product->supplier_id,
                'sku' => $product->sku,
                'name' => $product->name,
                'supplier' => $product->supplier ?? '—',
                'on_hand' => round($onHand, 3),
                'on_order' => round($onOrder, 3),
                'daily_sales' => round($velocity, 2),
                'days_cover' => $daysOfCover,
                'lead_days' => $lead,
                'suggested_qty' => $quantity,
                'estimated_cost' => $this->round($quantity * ((float) $product->avg_cost ?: (float) $product->cost_price)),
                'urgent' => ($daysOfCover !== null && $daysOfCover <= $lead) || $onHand <= 0 ? 'urgent' : '',
            ];
        }

        usort($suggestions, fn (array $a, array $b): int => [$b['urgent'], $a['days_cover'] ?? PHP_INT_MAX] <=> [$a['urgent'], $b['days_cover'] ?? PHP_INT_MAX]);

        return $suggestions;
    }

    /** @return list<array<string, mixed>> */
    public function deadStock(): array
    {
        $cutoff = CarbonImmutable::today()->subDays(config('pos.inventory.dead_stock_days'));

        $lastSold = DB::table('sale_items')
            ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->where('sales.shop_id', $this->shopId)
            ->where('sales.status', 'completed')
            ->when($this->branchId, fn (Builder $query) => $query->where('sales.branch_id', $this->branchId))
            ->selectRaw('sale_items.product_id, MAX(sales.created_at) as last_sold')
            ->groupBy('sale_items.product_id');

        return $this->stockedProducts()
            ->leftJoinSub($lastSold, 'last_sales', 'last_sales.product_id', '=', 'products.id')
            ->where('stock.quantity', '>', 0)
            ->where('products.created_at', '<', $cutoff)
            ->where(fn (Builder $query) => $query->whereNull('last_sales.last_sold')->orWhere('last_sales.last_sold', '<', $cutoff))
            ->select('products.sku', 'products.name', 'last_sales.last_sold')
            ->selectRaw('stock.quantity as quantity, stock.quantity * products.avg_cost as value')
            ->orderByDesc('value')
            ->get()
            ->map(fn ($row): array => ['sku' => $row->sku, 'name' => $row->name, 'quantity' => round((float) $row->quantity, 3), 'value' => $this->round($row->value), 'last_sold' => $row->last_sold ?? 'Never'])
            ->all();
    }

    /**
     * Pareto classes by revenue: A makes up the first 80%, B the next 15%, C the rest.
     *
     * @return list<array<string, mixed>>
     */
    public function abc(): array
    {
        $products = $this->topProducts('revenue', null);
        $total = array_sum(array_column($products, 'revenue'));
        $running = 0.0;
        $rows = [];

        foreach ($products as $product) {
            $before = $total > 0 ? $running / $total * 100 : 100;
            $running += $product['revenue'];

            $rows[] = [
                'class' => $before < 80 ? 'A' : ($before < 95 ? 'B' : 'C'),
                'sku' => $product['sku'],
                'name' => $product['name'],
                'revenue' => $product['revenue'],
                'share' => $this->percent($product['revenue'], $total),
                'cumulative' => $this->percent($running, $total),
            ];
        }

        return $rows;
    }

    /**
     * Annualised turnover on average inventory (opening and closing balances rebuilt from the ledger).
     *
     * @return array{cogs: float, average_inventory: float, turnover: ?float, days_inventory: ?float}
     */
    public function turnover(): array
    {
        $current = $this->valuation()['cost'];
        $movedSince = fn (CarbonImmutable $moment): float => (float) DB::table('stock_movements')
            ->where('shop_id', $this->shopId)
            ->when($this->branchId, fn (Builder $query) => $query->where('branch_id', $this->branchId))
            ->where('created_at', '>', $moment)
            ->selectRaw('COALESCE(SUM(quantity * unit_cost), 0) as value')
            ->value('value');

        $average = max(0, (($current - $movedSince($this->from)) + ($current - $movedSince($this->to))) / 2);
        $cogs = (float) $this->completed()->sum('cost_total');
        $turnover = $average > 0 ? $cogs * 365 / $this->days() / $average : null;

        return [
            'cogs' => $this->round($cogs),
            'average_inventory' => $this->round($average),
            'turnover' => $turnover === null ? null : round($turnover, 2),
            'days_inventory' => $turnover > 0 ? round(365 / $turnover, 1) : null,
        ];
    }

    /** @return array{by_type: list<array<string, mixed>>, by_staff: list<array<string, mixed>>} */
    public function shrinkage(): array
    {
        $base = fn (): Builder => DB::table('stock_movements')
            ->join('users', 'users.id', '=', 'stock_movements.user_id')
            ->where('stock_movements.shop_id', $this->shopId)
            ->when($this->branchId, fn (Builder $query) => $query->where('stock_movements.branch_id', $this->branchId))
            ->whereIn('stock_movements.type', ['damage', 'adjustment_out'])
            ->whereBetween('stock_movements.created_at', [$this->from, $this->to])
            ->selectRaw('COUNT(*) as entries, -SUM(quantity) as units, -SUM(quantity * unit_cost) as value')
            ->orderByDesc('value');

        $shape = fn (string $key) => fn ($row): array => [$key => $row->{$key}, 'entries' => (int) $row->entries, 'units' => round((float) $row->units, 3), 'value' => $this->round($row->value)];

        return [
            'by_type' => $base()->addSelect('stock_movements.type')->groupBy('stock_movements.type')->get()->map($shape('type'))->all(),
            'by_staff' => $base()->addSelect('users.name')->groupBy('users.id', 'users.name')->get()->map($shape('name'))->all(),
        ];
    }

    /** Everything the dashboard draws, as plain arrays so it can be cached and sent as JSON. */
    public function dashboard(): array
    {
        return [
            'range' => ['from' => $this->from->toDateString(), 'to' => $this->to->toDateString()],
            'kpis' => $this->kpis(),
            'daily' => $this->dailyTrend(),
            'monthly' => $this->monthlyTrend(),
            'heatmap' => $this->heatmap(),
            'top_products' => [
                'revenue' => $this->topProducts('revenue'),
                'profit' => $this->topProducts('profit'),
                'quantity' => $this->topProducts('quantity'),
            ],
            'categories' => $this->categories(),
            'payments' => $this->paymentMix(),
            'branches' => $this->branches(),
            'cashiers' => $this->cashiers(),
            'activity' => $this->staffActivity(),
            'inventory' => $this->valuation() + $this->turnover(),
            'reorder' => array_slice($this->reorderSuggestions(), 0, 8),
        ];
    }

    private function days(): int
    {
        return (int) $this->from->diffInDays($this->to->startOfDay()) + 1;
    }

    private function sales(CarbonImmutable $from, CarbonImmutable $to): Builder
    {
        return DB::table('sales')
            ->where('sales.shop_id', $this->shopId)
            ->when($this->branchId, fn (Builder $query) => $query->where('sales.branch_id', $this->branchId))
            ->whereBetween('sales.created_at', [$from, $to]);
    }

    private function completed(?CarbonImmutable $from = null, ?CarbonImmutable $to = null): Builder
    {
        return $this->sales($from ?? $this->from, $to ?? $this->to)->where('sales.status', 'completed');
    }

    private function itemsSold(): Builder
    {
        return $this->completed()->join('sale_items', 'sale_items.sale_id', '=', 'sales.id');
    }

    /** Tracked, undeleted products joined to their on-hand quantity as `stock`. */
    private function stockedProducts(): Builder
    {
        $stock = DB::table('stock_levels')
            ->where('shop_id', $this->shopId)
            ->when($this->branchId, fn (Builder $query) => $query->where('branch_id', $this->branchId))
            ->selectRaw('product_id, SUM(quantity) as quantity')
            ->groupBy('product_id');

        return DB::table('products')
            ->leftJoinSub($stock, 'stock', 'stock.product_id', '=', 'products.id')
            ->where('products.shop_id', $this->shopId)
            ->whereNull('products.deleted_at')
            ->where('products.track_stock', true);
    }

    /** @return array<string, float|int> */
    private function totals(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $sales = $this->completed($from, $to)
            ->selectRaw('COUNT(*) as transactions, SUM(total) as revenue, SUM(tax_total) as tax, SUM(discount_total) as discounts, SUM(cost_total) as cogs')
            ->first();

        $items = (float) $this->completed($from, $to)->join('sale_items', 'sale_items.sale_id', '=', 'sales.id')->sum('sale_items.quantity');

        $voids = $this->sales($from, $to)->where('sales.status', 'voided')->selectRaw('COUNT(*) as number, SUM(total) as value')->first();

        $revenue = $this->round($sales->revenue);
        $net = $this->round($revenue - (float) $sales->tax);
        $profit = $this->round($net - (float) $sales->cogs);
        $transactions = (int) $sales->transactions;

        return [
            'revenue' => $revenue,
            'net_revenue' => $net,
            'tax' => $this->round($sales->tax),
            'discounts' => $this->round($sales->discounts),
            'cogs' => $this->round($sales->cogs),
            'gross_profit' => $profit,
            'margin' => $this->percent($profit, $net),
            'transactions' => $transactions,
            'avg_basket' => $this->round($revenue / max(1, $transactions)),
            'items_sold' => round($items, 3),
            'voids' => (int) $voids->number,
            'void_value' => $this->round($voids->value),
        ];
    }

    private function round(mixed $value): float
    {
        return round((float) $value, 2);
    }

    private function percent(mixed $part, mixed $whole): float
    {
        return (float) $whole == 0.0 ? 0.0 : round((float) $part / (float) $whole * 100, 1);
    }
}
