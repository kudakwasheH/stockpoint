<x-layouts.app title="Point of sale">
    <x-slot:actions>
        <span class="badge">{{ $till->branch->name }}</span>
        <a class="btn btn-secondary btn-sm" href="{{ route('register.show', $till) }}">Close till</a>
    </x-slot:actions>

    <div class="grid gap-4 xl:grid-cols-[1fr_22rem]"
        x-data="pos(@js([
            'currency' => $shop->currency,
            'taxInclusive' => $shop->tax_inclusive,
            'discountLimit' => auth()->user()->can('sales.discount_unlimited') ? 100 : config('pos.cashier_discount_limit_percent'),
            'productsUrl' => route('pos.products'),
            'customersUrl' => route('pos.customers'),
            'checkoutUrl' => route('pos.checkout'),
            'csrf' => csrf_token(),
        ]))"
        x-on:keydown.window="shortcuts($event)">

        <section class="space-y-3">
            <div class="relative">
                <input x-ref="search" x-model="query" type="search" class="input py-3 text-base" autocomplete="off"
                    placeholder="Scan a barcode, or type a name or SKU  (F2)" aria-label="Product search"
                    x-on:input.debounce.150ms="search()" x-on:keydown.enter.prevent="submitSearch()"
                    x-on:keydown.arrow-down.prevent="move(1)" x-on:keydown.arrow-up.prevent="move(-1)">
                <ul x-cloak x-show="results.length" class="absolute z-10 mt-1 max-h-80 w-full overflow-y-auto rounded-lg border border-slate-200 bg-white shadow-lg">
                    <template x-for="(product, index) in results" :key="product.id">
                        <li>
                            <button type="button" class="flex w-full justify-between gap-3 px-3 py-2 text-left text-sm" :class="index === highlighted && 'bg-indigo-50'" x-on:click="add(product)">
                                <span><span x-text="product.name"></span> <span class="text-slate-400" x-text="product.sku"></span></span>
                                <span class="whitespace-nowrap"><span x-text="money(Math.round(product.price * 100))"></span>
                                    <span class="text-slate-500" x-show="product.stock !== null" x-text="`· ${product.stock} in stock`"></span></span>
                            </button>
                        </li>
                    </template>
                </ul>
            </div>

            <div class="card overflow-x-auto p-0">
                <table class="table">
                    <thead><tr><th>Item</th><th class="num">Price</th><th>Quantity</th><th>Discount</th><th class="num">Total</th><th></th></tr></thead>
                    <tbody>
                        <template x-for="(line, index) in cart" :key="line.id">
                            <tr>
                                <td>
                                    <span class="font-medium" x-text="line.name"></span>
                                    <span class="block text-xs" :class="line.stock !== null && line.quantity > line.stock ? 'text-red-700' : 'text-slate-500'" x-show="line.stock !== null" x-text="`${line.stock} in stock`"></span>
                                </td>
                                <td class="num" x-text="money(Math.round(line.price * 100))"></td>
                                <td>
                                    <div class="flex items-center gap-1">
                                        <button type="button" class="btn btn-secondary btn-sm" x-on:click="step(index, -1)" aria-label="One less">−</button>
                                        <input type="number" min="0" step="0.001" class="input w-20 text-center" x-model="line.quantity" aria-label="Quantity">
                                        <button type="button" class="btn btn-secondary btn-sm" x-on:click="step(index, 1)" aria-label="One more">+</button>
                                    </div>
                                </td>
                                <td>
                                    <input type="number" min="0" step="0.01" class="input w-24" x-model="line.discount" placeholder="0.00" aria-label="Discount">
                                    <span class="block text-xs text-red-700" x-show="overLimit(line)">Above your limit</span>
                                </td>
                                <td class="num font-medium" x-text="money(price(line).total)"></td>
                                <td><button type="button" class="btn btn-secondary btn-sm" x-on:click="cart.splice(index, 1)" aria-label="Remove">✕</button></td>
                            </tr>
                        </template>
                        <tr x-show="!cart.length"><td colspan="6" class="py-8 text-center text-slate-500">Scan or search to start a sale.</td></tr>
                    </tbody>
                </table>
            </div>
        </section>

        <aside class="space-y-3">
            <div class="card space-y-2">
                <p class="text-sm font-medium">Customer (optional)</p>
                <div x-show="customer" x-cloak class="flex items-center justify-between text-sm">
                    <span x-text="customer && `${customer.name} · owes ${money(Math.round(customer.balance * 100))}`"></span>
                    <button type="button" class="link" x-on:click="customer = null">Remove</button>
                </div>
                <div x-show="!customer">
                    <input type="search" class="input" x-model="customerQuery" x-on:input.debounce.250ms="findCustomers()" placeholder="Name or phone" aria-label="Customer search">
                    <template x-for="found in customers" :key="found.id">
                        <button type="button" class="block w-full px-2 py-1 text-left text-sm hover:bg-indigo-50" x-on:click="chooseCustomer(found)" x-text="`${found.name} ${found.phone ?? ''}`"></button>
                    </template>
                </div>
            </div>

            <div class="card space-y-1 text-sm">
                <p class="flex justify-between"><span>Discount</span><span x-text="money(sum('discount'))"></span></p>
                <p class="flex justify-between"><span>{{ $shop->tax_inclusive ? 'Tax (included)' : 'Tax' }}</span><span x-text="money(sum('tax'))"></span></p>
                <p class="flex justify-between border-t border-slate-200 pt-2 text-2xl font-bold"><span>Total</span><span x-text="money(sum('total'))"></span></p>
                <button type="button" class="btn mt-2 w-full py-3 text-base" x-show="!paying" x-bind:disabled="!cart.length" x-on:click="pay()">Pay (F9)</button>
            </div>

            <form class="card space-y-2" x-show="paying" x-cloak x-on:submit.prevent="checkout()">
                <template x-for="(payment, index) in payments" :key="index">
                    <div class="space-y-1">
                        <div class="flex gap-2">
                            <select class="input" x-model="payment.method" aria-label="Payment method">
                                @foreach (\App\Enums\PaymentMethod::cases() as $method)<option value="{{ $method->value }}">{{ $method->label() }}</option>@endforeach
                            </select>
                            <input type="number" step="0.01" min="0" class="input" x-model="payment.amount" data-amount aria-label="Amount">
                            <button type="button" class="btn btn-secondary btn-sm" x-show="payments.length > 1" x-on:click="payments.splice(index, 1)" aria-label="Remove payment">✕</button>
                        </div>
                        <input type="text" class="input" x-model="payment.reference" x-show="payment.method !== 'cash' && payment.method !== 'credit'" :placeholder="payment.method === 'mobile_money' ? 'EcoCash / OneMoney reference' : 'Reference'" aria-label="Reference">
                    </div>
                </template>
                <button type="button" class="link text-sm" x-on:click="addPayment()">+ Split payment</button>
                <p class="flex justify-between text-lg font-semibold">
                    <span x-text="change() >= 0 ? 'Change' : 'Still to pay'"></span>
                    <span :class="change() < 0 && 'text-red-700'" x-text="money(Math.abs(change()))"></span>
                </p>
                <button class="btn w-full py-3 text-base" x-bind:disabled="busy || change() < 0">Complete sale (F9)</button>
            </form>

            <p x-cloak x-show="error" x-text="error" role="alert" class="rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-800"></p>
        </aside>

        <div x-cloak x-show="completed" class="fixed inset-0 z-20 flex items-center justify-center bg-slate-900/60 p-4" role="dialog" aria-modal="true" aria-label="Sale complete">
            <div class="card w-full max-w-sm space-y-3 text-center">
                <p class="text-sm text-slate-500" x-text="completed?.number"></p>
                <p class="text-lg">Change due</p>
                <p class="text-4xl font-bold" x-text="completed && money(Math.round(completed.change * 100))"></p>
                <div class="flex justify-center gap-2">
                    <a class="btn btn-secondary" :href="completed?.receipt_url" target="_blank" rel="noopener">Print receipt</a>
                    <button type="button" class="btn" x-ref="newSale" x-on:click="newSale()">New sale</button>
                </div>
            </div>
        </div>
    </div>
</x-layouts.app>
