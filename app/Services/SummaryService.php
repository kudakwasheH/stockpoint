<?php

namespace App\Services;

use App\Support\Money;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/** Fills daily_sales_summaries. Running it again for the same day gives the same rows. */
class SummaryService
{
    public function summarize(CarbonImmutable $date, ?int $shopId = null): int
    {
        $range = [$date->startOfDay(), $date->endOfDay()];
        $day = $date->toDateString();

        return DB::transaction(function () use ($range, $day, $shopId): int {
            $base = DB::table('sales')
                ->where('sales.status', 'completed')
                ->whereBetween('sales.created_at', $range)
                ->when($shopId, fn ($query) => $query->where('sales.shop_id', $shopId));

            $items = (clone $base)
                ->join('sale_items', 'sale_items.sale_id', '=', 'sales.id')
                ->groupBy('sales.shop_id', 'sales.branch_id')
                ->selectRaw('sales.shop_id, sales.branch_id, SUM(sale_items.quantity) as items_sold')
                ->get()
                ->mapWithKeys(fn ($row) => ["{$row->shop_id}:{$row->branch_id}" => $row->items_sold]);

            $rows = $base
                ->groupBy('sales.shop_id', 'sales.branch_id')
                ->selectRaw('sales.shop_id, sales.branch_id, COUNT(*) as transactions, SUM(total) as revenue, SUM(tax_total) as tax, SUM(discount_total) as discounts, SUM(cost_total) as cogs')
                ->get()
                ->map(fn ($row): array => [
                    'shop_id' => $row->shop_id,
                    'branch_id' => $row->branch_id,
                    'date' => $day,
                    'transactions' => $row->transactions,
                    'items_sold' => Money::fromMilli(Money::milli($items["{$row->shop_id}:{$row->branch_id}"] ?? 0)),
                    'revenue' => Money::fromCents(Money::cents($row->revenue)),
                    'tax' => Money::fromCents(Money::cents($row->tax)),
                    'discounts' => Money::fromCents(Money::cents($row->discounts)),
                    'cogs' => Money::fromCents(Money::cents($row->cogs)),
                    'gross_profit' => Money::fromCents(Money::cents($row->revenue) - Money::cents($row->tax) - Money::cents($row->cogs)),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

            /* Drop rows for branches whose sales were all voided since the last run. */
            DB::table('daily_sales_summaries')
                ->where('date', $day)
                ->when($shopId, fn ($query) => $query->where('shop_id', $shopId))
                ->whereNotIn('branch_id', $rows->pluck('branch_id')->all())
                ->delete();

            DB::table('daily_sales_summaries')->upsert(
                $rows->all(),
                ['shop_id', 'branch_id', 'date'],
                ['transactions', 'items_sold', 'revenue', 'tax', 'discounts', 'cogs', 'gross_profit', 'updated_at'],
            );

            return $rows->count();
        });
    }
}
