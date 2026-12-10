<?php

namespace App\Http\Requests;

use App\Services\AnalyticsService;
use App\Support\TenantRule;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Date preset and branch filter shared by the dashboard and reports. */
class AnalyticsRequest extends FormRequest
{
    private const PRESETS = ['today' => 1, '7d' => 7, '30d' => 30, '90d' => 90];

    public function rules(): array
    {
        return [
            'preset' => ['nullable', Rule::in([...array_keys(self::PRESETS), 'custom'])],
            'from' => ['required_if:preset,custom', 'nullable', 'date_format:Y-m-d', 'after:2000-01-01'],
            'to' => ['required_if:preset,custom', 'nullable', 'date_format:Y-m-d', 'after_or_equal:from', 'before:2100-01-01'],
            'branch_id' => ['nullable', 'integer', TenantRule::exists('branches')],
        ];
    }

    public function preset(): string
    {
        return $this->validated('preset') ?? '30d';
    }

    /** @return array{from: string, to: string, branch_id: ?int} */
    public function filters(): array
    {
        $today = CarbonImmutable::today();

        if ($this->preset() === 'custom') {
            $to = CarbonImmutable::parse($this->validated('to'));
            /* Two years at most, so one request cannot scan the whole history. */
            $from = CarbonImmutable::parse($this->validated('from'))->max($to->subDays(730));
        } else {
            $to = $today;
            $from = $today->subDays(self::PRESETS[$this->preset()] - 1);
        }

        $branch = $this->validated('branch_id');

        return ['from' => $from->toDateString(), 'to' => $to->toDateString(), 'branch_id' => $branch === null ? null : (int) $branch];
    }

    public function analytics(): AnalyticsService
    {
        $filters = $this->filters();

        return new AnalyticsService($this->user()->shop_id, CarbonImmutable::parse($filters['from']), CarbonImmutable::parse($filters['to']), $filters['branch_id']);
    }
}
