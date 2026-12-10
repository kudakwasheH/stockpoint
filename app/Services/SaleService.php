<?php

namespace App\Services;

use App\Enums\PaymentMethod;
use App\Enums\StockMovementType;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\SalePayment;
use App\Models\Shop;
use App\Models\User;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SaleService
{
    public function __construct(
        private StockService $stock,
        private RegisterService $registers,
        private SummaryService $summaries,
        private AuditLogger $audit,
    ) {}

    /**
     * Complete a sale. Prices, costs and tax always come from the database; the client only
     * chooses products, quantities, discounts and how the customer paid.
     *
     * @param  array{token: string, customer_id?: ?int, items: list<array{product_id: int, quantity: string|float, discount?: string|float|null}>, payments?: list<array{method: string, amount: string|float, reference?: ?string}>}  $data
     */
    public function checkout(User $cashier, array $data): Sale
    {
        return DB::transaction(function () use ($cashier, $data): Sale {
            $shop = $this->stock->lockShop($cashier->shop_id);

            /* A repeated submission of the same cart returns the original sale. */
            $existing = Sale::query()->where('shop_id', $shop->id)->where('checkout_token', $data['token'])->first();

            if ($existing !== null) {
                return $existing;
            }

            $session = $this->registers->openSessionFor($cashier)
                ?? $this->fail('register', 'Open your till before selling.');

            $products = Product::query()
                ->where('shop_id', $shop->id)
                ->where('is_active', true)
                ->whereIn('id', array_column($data['items'], 'product_id'))
                ->get()
                ->keyBy('id');

            $lines = $this->priceLines($cashier, $shop, $products, $data['items']);
            $total = array_sum(array_column($lines, 'total'));

            $customer = empty($data['customer_id']) ? null
                : Customer::query()->where('shop_id', $shop->id)->lockForUpdate()->findOrFail($data['customer_id']);

            [$payments, $tendered, $change, $credit] = $this->settle($total, $data['payments'] ?? [], $customer);

            $number = $shop->next_sale_number;
            DB::table('shops')->where('id', $shop->id)->update(['next_sale_number' => $number + 1]);

            $sale = (new Sale)->forceFill([
                'shop_id' => $shop->id,
                'branch_id' => $session->branch_id,
                'register_session_id' => $session->id,
                'user_id' => $cashier->id,
                'customer_id' => $customer?->id,
                'number' => sprintf('SAL-%06d', $number),
                'checkout_token' => $data['token'],
                'status' => 'completed',
                'tax_inclusive' => $shop->tax_inclusive,
                'subtotal' => Money::fromCents(array_sum(array_column($lines, 'gross'))),
                'discount_total' => Money::fromCents(array_sum(array_column($lines, 'discount'))),
                'tax_total' => Money::fromCents(array_sum(array_column($lines, 'tax'))),
                'total' => Money::fromCents($total),
                'cost_total' => Money::fromCents(array_sum(array_column($lines, 'cost'))),
                'tendered' => Money::fromCents($tendered),
                'change_due' => Money::fromCents($change),
            ]);
            $sale->save();

            foreach ($lines as $line) {
                (new SaleItem)->forceFill([
                    'shop_id' => $shop->id,
                    'sale_id' => $sale->id,
                    'product_id' => $line['product']->id,
                    'name' => $line['product']->name,
                    'sku' => $line['product']->sku,
                    'quantity' => Money::fromMilli($line['quantity']),
                    'unit_price' => $line['product']->sell_price,
                    'unit_cost' => $line['product']->avg_cost,
                    'discount' => Money::fromCents($line['discount']),
                    'tax_rate' => $line['product']->tax_rate,
                    'tax_amount' => Money::fromCents($line['tax']),
                    'net_amount' => Money::fromCents($line['total'] - $line['tax']),
                    'line_total' => Money::fromCents($line['total']),
                    'cost_total' => Money::fromCents($line['cost']),
                ])->save();
            }

            foreach ($payments as $payment) {
                (new SalePayment)->forceFill(['shop_id' => $shop->id, 'sale_id' => $sale->id] + $payment)->save();
            }

            /* Stock rows are always locked in product order. */
            foreach (collect($lines)->sortBy(fn (array $line): int => $line['product']->id) as $line) {
                if ($line['product']->track_stock) {
                    $this->stock->move($line['product'], $session->branch_id, StockMovementType::Sale, Money::fromMilli(-$line['quantity']), $cashier->id, $sale, $sale->number);
                }
            }

            if ($credit > 0) {
                DB::table('customers')->where('id', $customer->id)->update(['balance' => Money::fromCents(Money::cents($customer->balance) + $credit)]);
            }

            $this->audit->log('sale.completed', $sale, new: ['number' => $sale->number, 'total' => $sale->total, 'discount' => $sale->discount_total],
                description: "Sale {$sale->number} for ".$shop->money($sale->total), actor: $cashier);

            return $sale;
        }, 3);
    }

    /** Void a sale: stock returns through the ledger, credit is reversed and the sale stays on record. */
    public function void(User $actor, Sale $sale, string $reason): Sale
    {
        $sale = DB::transaction(function () use ($actor, $sale, $reason): Sale {
            $shop = $this->stock->lockShop($sale->shop_id);
            $sale = Sale::query()->with(['items', 'payments', 'user'])->lockForUpdate()->findOrFail($sale->id);

            if ($sale->isVoided()) {
                $this->fail('reason', 'This sale is already voided.');
            }

            foreach ($sale->items->sortBy('product_id') as $item) {
                $product = Product::withTrashed()->findOrFail($item->product_id);
                $wasStocked = DB::table('stock_movements')
                    ->where('reference_type', $sale->getMorphClass())
                    ->where('reference_id', $sale->id)
                    ->where('product_id', $product->id)
                    ->exists();

                if ($wasStocked) {
                    $this->stock->move($product, $sale->branch_id, StockMovementType::SaleVoid, $item->quantity, $actor->id, $sale, "Void {$sale->number}", $item->unit_cost);
                }
            }

            $credit = $sale->payments->where('method', PaymentMethod::Credit)->sum(fn (SalePayment $payment): int => Money::cents($payment->amount));

            if ($credit > 0 && $sale->customer_id !== null) {
                $customer = Customer::query()->lockForUpdate()->findOrFail($sale->customer_id);
                DB::table('customers')->where('id', $customer->id)->update(['balance' => Money::fromCents(Money::cents($customer->balance) - $credit)]);
            }

            $sale->forceFill(['status' => 'voided', 'voided_at' => now(), 'voided_by' => $actor->id, 'void_reason' => $reason])->save();

            $this->audit->log('sale.voided', $sale, old: ['status' => 'completed'],
                new: ['status' => 'voided', 'reason' => $reason, 'original_cashier_id' => $sale->user_id, 'original_cashier' => $sale->user->name, 'total' => $sale->total],
                description: "Sale {$sale->number} by {$sale->user->name} (".$shop->money($sale->total).") voided: {$reason}", actor: $actor);

            return $sale;
        }, 3);

        /* Keep the long-range summary correct when an earlier day changes. */
        $this->summaries->summarize(CarbonImmutable::parse($sale->created_at), $sale->shop_id);

        return $sale;
    }

    /**
     * @param  Collection<int, Product>  $products
     * @param  list<array<string, mixed>>  $items
     * @return list<array{product: Product, quantity: int, gross: int, discount: int, tax: int, total: int, cost: int}>
     */
    private function priceLines(User $cashier, Shop $shop, Collection $products, array $items): array
    {
        $limit = $cashier->hasPermission('sales.discount_unlimited') ? 100 : (int) config('pos.cashier_discount_limit_percent');
        $lines = [];

        foreach ($items as $item) {
            $product = $products->get($item['product_id']) ?? $this->fail('items', 'A product in the cart is no longer available.');
            $quantity = Money::milli($item['quantity']);

            if ($quantity <= 0) {
                $this->fail('items', "Enter a quantity for {$product->name}.");
            }

            $gross = Money::mulDiv(Money::cents($product->sell_price), $quantity, 1000);
            $discount = Money::cents($item['discount'] ?? 0);

            if ($discount < 0 || $discount > $gross) {
                $this->fail('items', "The discount on {$product->name} is larger than the line.");
            }

            if ($discount * 100 > $gross * $limit) {
                $this->fail('discount', "Discounts above {$limit}% need a manager ({$product->name}).");
            }

            /* Tax rate in basis points: 15.00% is 1500. */
            $rate = Money::cents($product->tax_rate);

            if ($shop->tax_inclusive) {
                $total = $gross - $discount;
                $tax = Money::mulDiv($total, $rate, 10000 + $rate);
            } else {
                $tax = Money::mulDiv($gross - $discount, $rate, 10000);
                $total = $gross - $discount + $tax;
            }

            $lines[] = [
                'product' => $product,
                'quantity' => $quantity,
                'gross' => $gross,
                'discount' => $discount,
                'tax' => $tax,
                'total' => $total,
                'cost' => Money::mulDiv($quantity, Money::cost($product->avg_cost), 100000),
            ];
        }

        return $lines;
    }

    /**
     * Validate the payments and work out change. Only cash may exceed the total, and the
     * amount stored for cash is net of the change given back.
     *
     * @param  list<array<string, mixed>>  $input
     * @return array{0: list<array{method: PaymentMethod, amount: string, reference: ?string}>, 1: int, 2: int, 3: int}
     */
    private function settle(int $total, array $input, ?Customer $customer): array
    {
        $cash = 0;
        $other = 0;
        $credit = 0;
        $payments = [];

        foreach ($input as $row) {
            $method = PaymentMethod::from($row['method']);
            $amount = Money::cents($row['amount']);
            $reference = trim((string) ($row['reference'] ?? '')) ?: null;

            if ($amount <= 0) {
                $this->fail('payments', 'Payment amounts must be greater than zero.');
            }

            if ($method === PaymentMethod::Cash) {
                $cash += $amount;

                continue;
            }

            if ($method === PaymentMethod::MobileMoney && $reference === null) {
                $this->fail('payments', 'Enter the mobile money reference.');
            }

            $other += $amount;
            $credit += $method === PaymentMethod::Credit ? $amount : 0;
            $payments[] = ['method' => $method, 'amount' => Money::fromCents($amount), 'reference' => $reference];
        }

        if ($other > $total) {
            $this->fail('payments', 'Only cash may exceed the total.');
        }

        if ($cash + $other < $total) {
            $this->fail('payments', 'Payment is less than the total.');
        }

        if ($credit > 0) {
            if ($customer === null) {
                $this->fail('customer_id', 'Choose a customer for an on-account sale.');
            }

            if ($customer->credit_limit !== null && Money::cents($customer->balance) + $credit > Money::cents($customer->credit_limit)) {
                $this->fail('payments', "{$customer->name} would exceed their credit limit.");
            }
        }

        $change = $cash + $other - $total;

        if ($cash - $change > 0) {
            $payments[] = ['method' => PaymentMethod::Cash, 'amount' => Money::fromCents($cash - $change), 'reference' => null];
        }

        return [$payments, $cash + $other, $change, $credit];
    }

    private function fail(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }
}
