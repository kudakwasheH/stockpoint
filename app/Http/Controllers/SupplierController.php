<?php

namespace App\Http\Controllers;

use App\Models\PurchaseOrder;
use App\Models\Supplier;
use App\Rules\InternationalPhone;
use App\Support\PhoneNumber;
use App\Support\TenantRule;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SupplierController extends Controller
{
    public function index(): View
    {
        return view('suppliers.index', ['suppliers' => Supplier::query()->withCount('products')->orderBy('name')->paginate(25)]);
    }

    public function create(): View
    {
        return view('suppliers.form', ['supplier' => new Supplier(['lead_time_days' => 7])]);
    }

    public function store(Request $request): RedirectResponse
    {
        Supplier::create($this->validated($request));

        return redirect()->route('suppliers.index')->with('status', 'Supplier added.');
    }

    public function edit(Supplier $supplier): View
    {
        return view('suppliers.form', ['supplier' => $supplier]);
    }

    public function update(Request $request, Supplier $supplier): RedirectResponse
    {
        $supplier->update($this->validated($request, $supplier));

        return redirect()->route('suppliers.index')->with('status', 'Supplier updated.');
    }

    public function destroy(Supplier $supplier): RedirectResponse
    {
        if (PurchaseOrder::query()->where('supplier_id', $supplier->id)->exists()) {
            return back()->withErrors(['supplier' => 'This supplier has purchase orders and cannot be deleted.']);
        }

        $supplier->delete();

        return back()->with('status', 'Supplier deleted.');
    }

    private function validated(Request $request, ?Supplier $supplier = null): array
    {
        $request->merge(['phone' => PhoneNumber::normalize($request->input('phone'))]);

        return $request->validate([
            'name' => ['required', 'string', 'max:255', TenantRule::unique('suppliers', 'name')->ignore($supplier)],
            'phone' => ['nullable', new InternationalPhone],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
            'lead_time_days' => ['required', 'integer', 'min:0', 'max:365'],
        ]);
    }
}
