<?php

namespace App\Http\Controllers;

use App\Http\Requests\CheckoutRequest;
use App\Models\Customer;
use App\Models\Product;
use App\Models\StockLevel;
use App\Services\RegisterService;
use App\Services\SaleService;
use App\Support\PhoneNumber;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PosController extends Controller
{
    public function __construct(private RegisterService $registers) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $session = $this->registers->openSessionFor($user);

        if ($session === null) {
            return view('pos.open', ['branches' => TillController::branchesFor($user)]);
        }

        return view('pos.index', ['till' => $session->load('branch'), 'shop' => $user->shop]);
    }

    /** Barcode, SKU or name search. An exact barcode or SKU match is returned alone and flagged. */
    public function products(Request $request): JsonResponse
    {
        $session = $this->registers->openSessionFor($request->user());
        abort_if($session === null, 409, 'Open your till first.');

        $term = trim((string) $request->validate(['q' => ['required', 'string', 'max:100']])['q']);
        $active = fn () => Product::query()->where('is_active', true);

        $products = $active()->where('barcode', $term)->limit(1)->get();

        if ($products->isEmpty()) {
            $products = $active()->where('sku', $term)->limit(1)->get();
        }

        $exact = $products->isNotEmpty();

        if (! $exact) {
            $like = '%'.addcslashes($term, '%_\\').'%';
            $products = $active()->where(fn ($query) => $query->where('name', 'like', $like)->orWhere('sku', 'like', $like))->orderBy('name')->limit(20)->get();
        }

        $stock = StockLevel::query()->where('branch_id', $session->branch_id)->whereIn('product_id', $products->modelKeys())->pluck('quantity', 'product_id');

        return response()->json($products->map(fn (Product $product): array => [
            'id' => $product->id,
            'name' => $product->name,
            'sku' => $product->sku,
            'unit' => $product->unit,
            'price' => $product->sell_price,
            'tax_rate' => $product->tax_rate,
            'stock' => $product->track_stock ? (float) ($stock[$product->id] ?? 0) : null,
            'exact' => $exact,
        ]));
    }

    public function customers(Request $request): JsonResponse
    {
        $query = $request->validate(['q' => ['required', 'string', 'max:100']])['q'];
        $term = '%'.addcslashes($query, '%_\\').'%';
        $phone = '%'.addcslashes(PhoneNumber::searchTerm($query), '%_\\').'%';

        return response()->json(Customer::query()
            ->where(fn ($query) => $query->where('name', 'like', $term)->orWhere('phone', 'like', $phone))
            ->orderBy('name')
            ->limit(8)
            ->get(['id', 'name', 'phone', 'balance', 'credit_limit']));
    }

    public function checkout(CheckoutRequest $request, SaleService $sales): JsonResponse
    {
        $sale = $sales->checkout($request->user(), $request->validated());

        return response()->json([
            'number' => $sale->number,
            'total' => $sale->total,
            'change' => $sale->change_due,
            'receipt_url' => route('sales.receipt', $sale),
        ], 201);
    }
}
