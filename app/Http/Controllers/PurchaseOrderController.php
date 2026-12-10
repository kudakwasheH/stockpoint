<?php

namespace App\Http\Controllers;

use App\Enums\PurchaseOrderStatus;
use App\Http\Requests\PurchaseOrderRequest;
use App\Models\Branch;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\Supplier;
use App\Services\AnalyticsService;
use App\Services\PurchaseService;
use App\Support\TenantRule;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PurchaseOrderController extends Controller
{
    public function __construct(private PurchaseService $purchases) {}

    public function index(Request $request): View
    {
        $request->validate(['status' => ['nullable', Rule::enum(PurchaseOrderStatus::class)]]);

        return view('purchases.index', [
            'orders' => PurchaseOrder::query()
                ->with(['supplier', 'branch', 'user'])
                ->when($request->input('status'), fn ($query, $status) => $query->where('status', $status))
                ->latest('id')
                ->paginate(25)
                ->withQueryString(),
            'statuses' => PurchaseOrderStatus::cases(),
        ]);
    }

    /** With ?suggest=1 the order lines are pre-filled from the reorder suggestions. */
    public function create(Request $request): View
    {
        $request->validate([
            'supplier_id' => ['nullable', 'integer', TenantRule::exists('suppliers')],
            'branch_id' => ['nullable', 'integer', TenantRule::exists('branches')],
        ]);
        $supplierId = $request->integer('supplier_id') ?: null;
        $branchId = $request->integer('branch_id') ?: null;
        $products = Product::query()->where('track_stock', true)->orderBy('name')->get(['id', 'name', 'sku', 'cost_price']);
        $lines = [];

        if ($request->boolean('suggest')) {
            $today = CarbonImmutable::today();
            $costs = $products->pluck('cost_price', 'id');
            $lines = collect((new AnalyticsService($request->user()->shop_id, $today, $today, $branchId))->reorderSuggestions())
                ->when($supplierId, fn ($rows) => $rows->where('supplier_id', $supplierId))
                ->map(fn (array $row): array => ['product_id' => $row['product_id'], 'quantity' => $row['suggested_qty'], 'unit_cost' => $costs[$row['product_id']] ?? 0])
                ->values()
                ->all();
        }

        return view('purchases.create', [
            'products' => $products,
            'suppliers' => Supplier::query()->orderBy('name')->get(),
            'branches' => Branch::query()->where('is_active', true)->orderBy('name')->get(),
            'lines' => old('items', $lines),
            'supplierId' => $supplierId,
            'branchId' => $branchId,
        ]);
    }

    public function store(PurchaseOrderRequest $request): RedirectResponse
    {
        $order = $this->purchases->create($request->user(), $request->validated());

        return redirect()->route('purchases.show', $order)->with('status', "{$order->number} created.");
    }

    public function show(PurchaseOrder $purchaseOrder): View
    {
        return view('purchases.show', ['order' => $purchaseOrder->load(['supplier', 'branch', 'user', 'items.product'])]);
    }

    public function receive(Request $request, PurchaseOrder $purchaseOrder): RedirectResponse
    {
        $data = $request->validate([
            'quantities' => ['required', 'array'],
            'quantities.*' => ['nullable', 'decimal:0,3', 'min:0', 'max:1000000'],
        ]);

        $this->purchases->receive($request->user(), $purchaseOrder, $data['quantities']);

        return back()->with('status', 'Goods received.');
    }

    public function cancel(Request $request, PurchaseOrder $purchaseOrder): RedirectResponse
    {
        $this->purchases->cancel($request->user(), $purchaseOrder);

        return back()->with('status', 'Order cancelled.');
    }
}
