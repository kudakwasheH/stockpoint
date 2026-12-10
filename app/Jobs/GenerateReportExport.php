<?php

namespace App\Jobs;

use App\Models\ReportExport;
use App\Services\AnalyticsService;
use App\Services\ReportService;
use App\Support\Tenant;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class GenerateReportExport implements ShouldQueue
{
    use Queueable;

    public int $timeout = 600;

    public function __construct(public int $exportId, public int $shopId) {}

    public function handle(ReportService $reports, Tenant $tenant): void
    {
        $tenant->run($this->shopId, function () use ($reports): void {
            $export = ReportExport::query()->findOrFail($this->exportId);
            $filters = $export->filters;

            $analytics = new AnalyticsService($this->shopId, CarbonImmutable::parse($filters['from']), CarbonImmutable::parse($filters['to']), $filters['branch_id']);

            $handle = fopen('php://temp', 'w+');
            $reports->writeCsv($reports->build($export->report, $analytics), $handle);
            rewind($handle);

            $path = "exports/{$this->shopId}/{$export->report}-".Str::random(20).'.csv';
            Storage::disk(config('pos.export_disk'))->put($path, $handle);

            $export->forceFill(['status' => 'ready', 'path' => $path])->save();
        });
    }

    public function failed(?Throwable $exception): void
    {
        ReportExport::query()->whereKey($this->exportId)->update(['status' => 'failed']);
    }
}
