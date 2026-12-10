<?php

namespace App\Http\Controllers;

use App\Http\Requests\AnalyticsRequest;
use App\Models\Branch;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        return view('dashboard', ['branches' => Branch::query()->orderBy('name')->get()]);
    }

    public function data(AnalyticsRequest $request): JsonResponse
    {
        $filters = $request->filters();
        $key = "dashboard:{$request->user()->shop_id}:{$filters['from']}:{$filters['to']}:{$filters['branch_id']}";

        return response()->json(Cache::remember($key, config('pos.dashboard_cache_seconds'), fn (): array => $request->analytics()->dashboard()));
    }
}
