<?php

namespace App\Http\Controllers;

use App\Enums\PaymentMethod;
use App\Models\Customer;
use App\Rules\InternationalPhone;
use App\Services\RegisterService;
use App\Support\PhoneNumber;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CustomerController extends Controller
{
    public function index(Request $request): View
    {
        $search = addcslashes((string) $request->string('q'), '%_\\');
        $phone = addcslashes(PhoneNumber::searchTerm((string) $request->string('q')), '%_\\');

        return view('customers.index', [
            'customers' => Customer::query()
                ->when($search !== '', fn ($query) => $query->where(fn ($inner) => $inner->where('name', 'like', "%{$search}%")->orWhere('phone', 'like', "%{$phone}%")))
                ->orderBy('name')
                ->paginate(25)
                ->withQueryString(),
        ]);
    }

    public function create(): View
    {
        return view('customers.form', ['customer' => new Customer]);
    }

    public function store(Request $request): RedirectResponse
    {
        Customer::create($this->validated($request));

        return redirect()->route('customers.index')->with('status', 'Customer added.');
    }

    public function show(Customer $customer): View
    {
        return view('customers.show', [
            'customer' => $customer,
            'sales' => $customer->sales()->latest('id')->paginate(15, ['*'], 'sales'),
            'payments' => $customer->payments()->with('user')->latest('id')->paginate(15, ['*'], 'payments'),
            'methods' => array_filter(PaymentMethod::cases(), fn (PaymentMethod $method): bool => $method !== PaymentMethod::Credit),
        ]);
    }

    public function edit(Customer $customer): View
    {
        return view('customers.form', ['customer' => $customer]);
    }

    public function update(Request $request, Customer $customer): RedirectResponse
    {
        $customer->update($this->validated($request));

        return redirect()->route('customers.show', $customer)->with('status', 'Customer updated.');
    }

    public function payment(Request $request, Customer $customer, RegisterService $registers): RedirectResponse
    {
        $data = $request->validate([
            'method' => ['required', Rule::enum(PaymentMethod::class)->except([PaymentMethod::Credit])],
            'amount' => ['required', 'decimal:0,2', 'gt:0', 'max:99999999'],
            'reference' => ['nullable', 'string', 'max:100'],
        ]);

        $registers->receiveAccountPayment($request->user(), $customer, PaymentMethod::from($data['method']), $data['amount'], $data['reference'] ?? null);

        return back()->with('status', 'Payment recorded.');
    }

    private function validated(Request $request): array
    {
        $request->merge(['phone' => PhoneNumber::normalize($request->input('phone'))]);

        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', new InternationalPhone],
            'email' => ['nullable', 'email', 'max:255'],
            'credit_limit' => ['nullable', 'decimal:0,2', 'min:0', 'max:99999999'],
        ]);
    }
}
