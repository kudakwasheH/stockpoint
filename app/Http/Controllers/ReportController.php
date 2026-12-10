<?php

namespace App\Http\Controllers;

use App\Http\Requests\AnalyticsRequest;
use App\Jobs\GenerateReportExport;
use App\Models\Branch;
use App\Models\ReportExport;
use App\Models\Sale;
use App\Services\ReportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function __construct(private ReportService $reports) {}

    public function index(AnalyticsRequest $request, string $report = 'summary'): View
    {
        abort_unless(isset(ReportService::REPORTS[$report]), 404);

        $table = $this->reports->build($report, $request->analytics());
        $page = LengthAwarePaginator::resolveCurrentPage();

        return view('reports.index', [
            'report' => $report,
            'reports' => ReportService::REPORTS,
            'columns' => $table['columns'],
            'rows' => new LengthAwarePaginator(array_slice($table['rows'], ($page - 1) * 50, 50), count($table['rows']), 50, $page, ['path' => $request->url(), 'query' => $request->query()]),
            'filters' => $request->filters(),
            'preset' => $request->preset(),
            'branches' => Branch::query()->orderBy('name')->get(),
            'exports' => ReportExport::query()->where('user_id', $request->user()->id)->latest('id')->limit(5)->get(),
        ]);
    }

    public function export(AnalyticsRequest $request, string $report): StreamedResponse|RedirectResponse
    {
        abort_unless(isset(ReportService::REPORTS[$report]), 404);

        $filters = $request->filters();
        $volume = Sale::query()
            ->whereBetween('created_at', [$filters['from'].' 00:00:00', $filters['to'].' 23:59:59'])
            ->count();

        if ($volume > config('pos.export_queue_threshold')) {
            $export = (new ReportExport)->forceFill(['user_id' => $request->user()->id, 'report' => $report, 'filters' => $filters]);
            $export->save();
            GenerateReportExport::dispatch($export->id, $request->user()->shop_id);

            return back()->with('status', 'This is a large export. It will appear under "Your exports" when ready.');
        }

        /* Built before streaming: the response body is sent after the tenant has been released. */
        $table = $this->reports->build($report, $request->analytics());

        return response()->streamDownload(function () use ($table): void {
            $handle = fopen('php://output', 'w');
            $this->reports->writeCsv($table, $handle);
            fclose($handle);
        }, "{$report}-{$filters['from']}-to-{$filters['to']}.csv", ['Content-Type' => 'text/csv']);
    }

    public function download(Request $request, ReportExport $reportExport): StreamedResponse
    {
        abort_unless($reportExport->user_id === $request->user()->id && $reportExport->status === 'ready', 404);

        return Storage::disk(config('pos.export_disk'))->download($reportExport->path, "{$reportExport->report}.csv");
    }
}
