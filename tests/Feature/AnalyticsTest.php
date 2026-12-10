<?php

use App\Enums\Role;
use App\Jobs\GenerateReportExport;
use App\Models\ReportExport;
use App\Services\AnalyticsService;
use App\Services\ReportService;
use App\Services\SaleService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-06-15 14:00'));
    ['shop' => $this->shop, 'branch' => $this->branch, 'owner' => $this->owner] = makeShop();
    $this->product = stockedProduct($this->owner, $this->branch, '100', ['name' => 'Beans']);
    openTill($this->owner, $this->branch);
    $sell = fn (string $quantity, string $amount) => app(SaleService::class)->checkout($this->owner, cart($this->product, $quantity, [cash($amount)]));

    $this->travelTo(CarbonImmutable::parse('2026-06-14 10:00'));
    $sell('1', '10.00');
    $this->travelTo(CarbonImmutable::parse('2026-06-15 09:00'));
    $sell('3', '30.00');
    app(SaleService::class)->void($this->owner, $sell('2', '20.00'), 'Mistake');
    $this->travelTo(CarbonImmutable::parse('2026-06-15 14:00'));

    $other = makeShop();
    $theirs = stockedProduct($other['owner'], $other['branch']);
    openTill($other['owner'], $other['branch']);
    app(SaleService::class)->checkout($other['owner'], cart($theirs, '5', [cash('50.00')]));

    $today = CarbonImmutable::today();
    $this->analytics = new AnalyticsService($this->shop->id, $today, $today);
});

test('KPIs count completed sales of this shop only and compare with the previous period', function () {
    $kpis = $this->analytics->kpis();

    /* Revenue 30.00 includes 3.91 tax; cost is 3 x 6.00. */
    expect($kpis['revenue'])->toBe(['value' => 30.0, 'change' => 200.0])
        ->and($kpis['tax']['value'])->toBe(3.91)
        ->and($kpis['net_revenue']['value'])->toBe(26.09)
        ->and($kpis['cogs']['value'])->toBe(18.0)
        ->and($kpis['gross_profit']['value'])->toBe(8.09)
        ->and($kpis['margin']['value'])->toBe(31.0)
        ->and($kpis['transactions']['value'])->toBe(1)
        ->and($kpis['items_sold']['value'])->toBe(3.0)
        ->and($kpis['voids']['value'])->toBe(1)
        ->and($kpis['void_value']['value'])->toBe(20.0);
});

test('cashier signals, inventory figures and ABC classes are derived from the data', function () {
    $cashier = $this->analytics->cashiers()[0];

    expect($cashier['void_rate'])->toBe(50.0)
        ->and($cashier['look_closer'])->toContain('High void rate')
        ->and($this->analytics->valuation()['cost'])->toBe(576.0)
        ->and($this->analytics->abc()[0])->toMatchArray(['name' => 'Beans', 'class' => 'A'])
        ->and($this->analytics->heatmap()[0])->toMatchArray(['weekday' => 0, 'hour' => 9, 'transactions' => 1]);
});

test('every report builds', function (string $report) {
    expect(app(ReportService::class)->build($report, $this->analytics))->toHaveKeys(['columns', 'rows']);
})->with(array_keys(ReportService::REPORTS));

test('the dashboard data is served as JSON to managers but not cashiers', function () {
    $this->actingAs($this->owner)->getJson('/dashboard/data?preset=7d')
        ->assertOk()->assertJsonPath('kpis.revenue.value', 40)->assertJsonCount(7, 'daily')->assertJsonCount(12, 'monthly');

    $this->actingAs(member($this->shop, Role::Cashier, $this->branch))->getJson('/dashboard/data')->assertForbidden();
});

test('the summary command can run repeatedly without duplicating figures', function () {
    $this->artisan('pos:summarize')->assertSuccessful();
    $this->artisan('pos:summarize')->assertSuccessful();

    $rows = DB::table('daily_sales_summaries')->where('shop_id', $this->shop->id)->orderBy('date')->get();

    expect($rows)->toHaveCount(2)->and((float) $rows[1]->revenue)->toBe(30.0);
});

test('reports export as CSV and large periods are queued', function () {
    Storage::fake('local');
    $this->actingAs($this->owner);

    expect($this->get('/reports/products/export')->assertOk()->streamedContent())->toContain('Beans');

    config(['pos.export_queue_threshold' => 0]);
    Queue::fake();
    $this->get('/reports/products/export')->assertRedirect();
    Queue::assertPushed(GenerateReportExport::class);

    $export = ReportExport::sole();
    app()->call([new GenerateReportExport($export->id, $this->shop->id), 'handle']);

    expect($export->fresh()->status)->toBe('ready');
    expect($this->get("/reports/downloads/{$export->id}")->assertOk()->streamedContent())->toContain('Beans');
});
