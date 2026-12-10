<?php

namespace App\Http\Controllers;

use App\Models\Sale;
use App\Models\User;
use App\Services\SaleService;
use App\Support\TenantRule;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SaleController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:20'],
            'status' => ['nullable', Rule::in(['completed', 'voided'])],
            'user_id' => ['nullable', 'integer', TenantRule::exists('users')],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
        ]);
        $viewAll = $request->user()->can('sales.view_all');

        return view('sales.index', [
            'sales' => Sale::query()
                ->with(['user', 'branch', 'customer'])
                ->when(! $viewAll, fn ($query) => $query->where('user_id', $request->user()->id))
                ->when($viewAll ? ($filters['user_id'] ?? null) : null, fn ($query, $id) => $query->where('user_id', $id))
                ->when($filters['q'] ?? null, fn ($query, $number) => $query->where('number', 'like', '%'.addcslashes($number, '%_\\').'%'))
                ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
                ->when($filters['from'] ?? null, fn ($query, $date) => $query->where('created_at', '>=', $date.' 00:00:00'))
                ->when($filters['to'] ?? null, fn ($query, $date) => $query->where('created_at', '<=', $date.' 23:59:59'))
                ->latest('id')
                ->paginate(25)
                ->withQueryString(),
            'users' => $viewAll ? User::query()->orderBy('name')->get() : collect(),
        ]);
    }

    public function show(Request $request, Sale $sale): View
    {
        $this->authorizeAccess($request, $sale);

        return view('sales.show', ['sale' => $sale->load(['items', 'payments', 'user', 'branch', 'customer', 'voidedBy'])]);
    }

    public function receipt(Request $request, Sale $sale): View
    {
        $this->authorizeAccess($request, $sale);

        return view('sales.receipt', ['sale' => $sale->load(['items', 'payments', 'user', 'branch', 'customer']), 'shop' => $request->user()->shop]);
    }

    public function void(Request $request, Sale $sale, SaleService $sales): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'min:3', 'max:500']]);

        $sales->void($request->user(), $sale, $data['reason']);

        return back()->with('status', "{$sale->number} voided.");
    }

    private function authorizeAccess(Request $request, Sale $sale): void
    {
        abort_unless($sale->user_id === $request->user()->id || $request->user()->can('sales.view_all'), 404);
    }
}
