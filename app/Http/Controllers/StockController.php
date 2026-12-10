<?php

namespace App\Http\Controllers;

use App\Enums\StockMovementType;
use App\Models\Branch;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use App\Services\InventoryService;
use App\Support\TenantRule;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class StockController extends Controller
{
    public function __construct(private InventoryService $inventory) {}

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'branch_id' => ['nullable', 'integer', TenantRule::exists('branches')],
            'q' => ['nullable', 'string', 'max:100'],
            'low' => ['nullable', 'boolean'],
        ]);
        $branches = Branch::query()->orderBy('name')->get();
        $branchId = $filters['branch_id'] ?? null;

        $onHand = '(select coalesce(sum(quantity), 0) from stock_levels where stock_levels.product_id = products.id'.($branchId ? ' and stock_levels.branch_id = '.(int) $branchId : '').')';

        return view('stock.index', [
            'products' => $this->searchProducts((string) ($filters['q'] ?? ''))
                ->with('stockLevels')
                ->when(! empty($filters['low']), fn (Builder $query) => $query->whereRaw("{$onHand} <= products.reorder_level"))
                ->paginate(25)
                ->withQueryString(),
            'branches' => $branches,
            'shownBranches' => $branchId ? $branches->where('id', $branchId) : $branches,
        ]);
    }

    public function movements(Request $request): View
    {
        $filters = $request->validate([
            'branch_id' => ['nullable', 'integer', TenantRule::exists('branches')],
            'user_id' => ['nullable', 'integer', TenantRule::exists('users')],
            'type' => ['nullable', Rule::enum(StockMovementType::class)],
            'q' => ['nullable', 'string', 'max:100'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
        ]);
        $search = addcslashes((string) ($filters['q'] ?? ''), '%_\\');

        return view('stock.movements', [
            'movements' => StockMovement::query()
                ->with(['product', 'branch', 'user'])
                ->when($filters['branch_id'] ?? null, fn (Builder $query, $id) => $query->where('branch_id', $id))
                ->when($filters['user_id'] ?? null, fn (Builder $query, $id) => $query->where('user_id', $id))
                ->when($filters['type'] ?? null, fn (Builder $query, $type) => $query->where('type', $type))
                ->when($filters['from'] ?? null, fn (Builder $query, $date) => $query->where('created_at', '>=', $date.' 00:00:00'))
                ->when($filters['to'] ?? null, fn (Builder $query, $date) => $query->where('created_at', '<=', $date.' 23:59:59'))
                ->when($search !== '', fn (Builder $query) => $query->whereIn('product_id', Product::withTrashed()->where(fn ($inner) => $inner->where('name', 'like', "%{$search}%")->orWhere('sku', 'like', "%{$search}%"))->select('id')))
                ->latest('id')
                ->paginate(50)
                ->withQueryString(),
            'branches' => Branch::query()->orderBy('name')->get(),
            'users' => User::query()->orderBy('name')->get(),
            'types' => StockMovementType::cases(),
        ]);
    }

    public function adjustForm(): View
    {
        return view('stock.adjust', $this->formData() + ['types' => StockMovementType::manual()]);
    }

    public function adjust(Request $request): RedirectResponse
    {
        $data = $request->validate($this->movementRules() + [
            'branch_id' => ['required', 'integer', TenantRule::exists('branches')],
            'type' => ['required', Rule::enum(StockMovementType::class)->only(StockMovementType::manual())],
            'reason' => ['required', 'string', 'min:3', 'max:200'],
        ]);

        $this->inventory->adjust($request->user(), Product::findOrFail($data['product_id']), (int) $data['branch_id'], StockMovementType::from($data['type']), $data['quantity'], $data['reason']);

        return back()->with('status', 'Stock adjusted.');
    }

    public function takeForm(Request $request): View
    {
        $request->validate(['branch_id' => ['nullable', 'integer', TenantRule::exists('branches')], 'q' => ['nullable', 'string', 'max:100']]);
        $branches = Branch::query()->where('is_active', true)->orderBy('name')->get();
        $branchId = $request->integer('branch_id') ?: ($request->user()->branch_id ?? $branches->first()?->id);

        return view('stock.take', [
            'branches' => $branches,
            'branchId' => $branchId,
            'products' => $this->searchProducts((string) $request->string('q'))->with('stockLevels')->paginate(50)->withQueryString(),
        ]);
    }

    public function take(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'branch_id' => ['required', 'integer', TenantRule::exists('branches')],
            'note' => ['nullable', 'string', 'max:150'],
            'counts' => ['required', 'array', 'max:100'],
            'counts.*' => ['nullable', 'decimal:0,3', 'min:0', 'max:1000000'],
        ]);

        $counts = array_filter($data['counts'], fn ($value): bool => $value !== null);
        $products = Product::query()->whereKey(array_keys($counts))->get();

        $changed = DB::transaction(fn (): int => $products->sum(
            fn (Product $product): int => $this->inventory->stockTake($request->user(), $product, (int) $data['branch_id'], $counts[$product->id], $data['note'] ?? null) === 0 ? 0 : 1
        ), 3);

        return back()->with('status', "Stock take saved: {$products->count()} counted, {$changed} adjusted.");
    }

    public function transferForm(): View
    {
        return view('stock.transfer', $this->formData());
    }

    public function transfer(Request $request): RedirectResponse
    {
        $data = $request->validate($this->movementRules() + [
            'from_branch_id' => ['required', 'integer', TenantRule::exists('branches')],
            'to_branch_id' => ['required', 'integer', 'different:from_branch_id', TenantRule::exists('branches')],
            'note' => ['nullable', 'string', 'max:150'],
        ]);

        $this->inventory->transfer($request->user(), Product::findOrFail($data['product_id']), (int) $data['from_branch_id'], (int) $data['to_branch_id'], $data['quantity'], $data['note'] ?? null);

        return back()->with('status', 'Stock transferred.');
    }

    private function movementRules(): array
    {
        return [
            'product_id' => ['required', 'integer', TenantRule::exists('products')->whereNull('deleted_at')],
            'quantity' => ['required', 'decimal:0,3', 'gt:0', 'max:1000000'],
        ];
    }

    private function searchProducts(string $term): Builder
    {
        $search = addcslashes($term, '%_\\');

        return Product::query()
            ->where('track_stock', true)
            ->when($search !== '', fn (Builder $query) => $query->where(fn (Builder $inner) => $inner->where('name', 'like', "%{$search}%")->orWhere('sku', 'like', "%{$search}%")->orWhere('barcode', $search)))
            ->orderBy('name');
    }

    private function formData(): array
    {
        return [
            'products' => $this->searchProducts('')->get(['id', 'name', 'sku']),
            'branches' => Branch::query()->where('is_active', true)->orderBy('name')->get(),
        ];
    }
}
