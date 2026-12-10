<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProductRequest;
use App\Models\Branch;
use App\Models\Category;
use App\Models\Product;
use App\Models\Supplier;
use App\Services\InventoryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(Request $request): View
    {
        $search = addcslashes((string) $request->string('q'), '%_\\');

        return view('products.index', [
            'products' => Product::query()
                ->with('category')
                ->withSum('stockLevels', 'quantity')
                ->when($search !== '', fn ($query) => $query->where(fn ($inner) => $inner->where('name', 'like', "%{$search}%")->orWhere('sku', 'like', "%{$search}%")->orWhere('barcode', $search)))
                ->when($request->integer('category_id'), fn ($query, $id) => $query->where('category_id', $id))
                ->orderBy('name')
                ->paginate(25)
                ->withQueryString(),
            'categories' => Category::query()->orderBy('name')->get(),
        ]);
    }

    public function create(): View
    {
        return view('products.form', ['product' => new Product] + $this->formData());
    }

    public function store(ProductRequest $request, InventoryService $inventory): RedirectResponse
    {
        $data = $request->validated();
        $opening = $request->user()->can('stock.adjust') ? ($data['opening'] ?? []) : [];
        unset($data['opening']);

        $inventory->createProduct($request->user(), $data, $opening);

        return redirect()->route('products.index')->with('status', 'Product added.');
    }

    public function edit(Product $product): View
    {
        return view('products.form', ['product' => $product] + $this->formData());
    }

    public function update(ProductRequest $request, Product $product): RedirectResponse
    {
        $data = $request->validated();
        unset($data['opening']);
        $product->update($data);

        return redirect()->route('products.index')->with('status', 'Product updated.');
    }

    public function destroy(Product $product): RedirectResponse
    {
        $product->delete();

        return redirect()->route('products.index')->with('status', 'Product deleted.');
    }

    private function formData(): array
    {
        return [
            'categories' => Category::query()->orderBy('name')->get(),
            'suppliers' => Supplier::query()->orderBy('name')->get(),
            'branches' => Branch::query()->where('is_active', true)->orderBy('name')->get(),
        ];
    }
}
