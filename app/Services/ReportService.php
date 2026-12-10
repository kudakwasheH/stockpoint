<?php

namespace App\Services;

use Illuminate\Support\Str;

/** Turns analytics results into flat tables for the reports page and CSV export. */
class ReportService
{
    /** @var array<string, string> */
    public const REPORTS = [
        'summary' => 'Sales summary',
        'daily' => 'Daily revenue and profit',
        'monthly' => '12-month trend',
        'products' => 'Product performance',
        'categories' => 'Categories',
        'payments' => 'Payment methods',
        'branches' => 'Branch comparison',
        'cashiers' => 'Cashier performance',
        'activity' => 'Staff activity',
        'valuation' => 'Stock valuation and turnover',
        'reorder' => 'Reorder suggestions',
        'dead-stock' => 'Dead stock',
        'abc' => 'ABC analysis',
        'shrinkage' => 'Shrinkage by type',
        'shrinkage-staff' => 'Shrinkage by staff',
    ];

    /** @return array{columns: array<string, string>, rows: list<array<string, mixed>>} */
    public function build(string $report, AnalyticsService $analytics): array
    {
        $rows = match ($report) {
            'summary' => $this->metrics($analytics->kpis()),
            'daily' => $analytics->dailyTrend(),
            'monthly' => $analytics->monthlyTrend(),
            'products' => $analytics->topProducts('revenue', null),
            'categories' => $analytics->categories(),
            'payments' => $analytics->paymentMix(),
            'branches' => $analytics->branches(),
            'cashiers' => $analytics->cashiers(),
            'activity' => $analytics->staffActivity(),
            'valuation' => collect($analytics->valuation() + $analytics->turnover())->map(fn ($value, $key) => ['metric' => Str::headline($key), 'value' => $value])->values()->all(),
            'reorder' => $analytics->reorderSuggestions(),
            'dead-stock' => $analytics->deadStock(),
            'abc' => $analytics->abc(),
            'shrinkage' => $analytics->shrinkage()['by_type'],
            'shrinkage-staff' => $analytics->shrinkage()['by_staff'],
        };

        $columns = [];

        foreach (array_keys($rows[0] ?? []) as $key) {
            if (! in_array($key, ['product_id', 'supplier_id', 'user_id'], true)) {
                $columns[$key] = Str::headline($key);
            }
        }

        return ['columns' => $columns, 'rows' => $rows];
    }

    /**
     * @param  array{columns: array<string, string>, rows: list<array<string, mixed>>}  $table
     * @param  resource  $handle
     */
    public function writeCsv(array $table, $handle): void
    {
        fputcsv($handle, array_values($table['columns']), escape: '');

        foreach ($table['rows'] as $row) {
            fputcsv($handle, array_map(fn (string $key) => $this->safeCell($row[$key] ?? ''), array_keys($table['columns'])), escape: '');
        }
    }

    /** Stop spreadsheet programs from running text that looks like a formula. */
    private function safeCell(mixed $value): mixed
    {
        return is_string($value) && preg_match('/^[=+\-@\t\r]/', $value) ? "'".$value : $value;
    }

    /**
     * @param  array<string, array{value: float|int, change: ?float}>  $kpis
     * @return list<array<string, mixed>>
     */
    private function metrics(array $kpis): array
    {
        return collect($kpis)->map(fn (array $kpi, string $key): array => ['metric' => Str::headline($key), 'value' => $kpi['value'], 'change_percent' => $kpi['change']])->values()->all();
    }
}
