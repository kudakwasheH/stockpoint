<?php

namespace App\Console\Commands;

use App\Services\SummaryService;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;

class SummarizeSales extends Command
{
    protected $signature = 'pos:summarize {--from= : First date (default yesterday)} {--to= : Last date (default today)}';

    protected $description = 'Rebuild daily sales summaries (safe to run repeatedly)';

    public function handle(SummaryService $summaries): int
    {
        $from = CarbonImmutable::parse($this->option('from') ?? 'yesterday')->startOfDay();
        $to = CarbonImmutable::parse($this->option('to') ?? 'today')->startOfDay();
        $rows = 0;

        for ($date = $from; $date->lte($to); $date = $date->addDay()) {
            $rows += $summaries->summarize($date);
        }

        $this->info("Summarised {$from->toDateString()} to {$to->toDateString()}: {$rows} rows.");

        return self::SUCCESS;
    }
}
