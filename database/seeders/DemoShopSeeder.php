<?php

namespace Database\Seeders;

use App\Enums\PaymentMethod;
use App\Enums\Role;
use App\Enums\StockMovementType;
use App\Models\Branch;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Shop;
use App\Models\StockLevel;
use App\Models\Supplier;
use App\Models\User;
use App\Services\InventoryService;
use App\Services\PurchaseService;
use App\Services\RegisterService;
use App\Services\SaleService;
use App\Services\ShopRegistrar;
use App\Services\StaffService;
use App\Services\SummaryService;
use App\Support\Money;
use App\Support\Tenant;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * One demo shop with staff for every role, 30 products and 90 days of trading.
 * Everything goes through the real services, so the ledger, tills and audit trail agree.
 */
class DemoShopSeeder extends Seeder
{
    private const SHOP_CODE = 'DEMO22';

    private const PASSWORD = 'Password123';

    /** category => [name, cost, price] */
    private const CATALOGUE = [
        'Groceries' => [['Maize meal 10kg', 5.20, 7.00], ['White sugar 2kg', 1.90, 2.60], ['Cooking oil 2L', 3.10, 4.20], ['Rice 2kg', 2.20, 3.10], ['Flour 2kg', 1.70, 2.40], ['Table salt 1kg', 0.35, 0.60], ['Tea leaves 250g', 1.10, 1.70]],
        'Drinks' => [['Mazoe orange 2L', 2.40, 3.40], ['Cola 500ml', 0.45, 0.80], ['Mineral water 1L', 0.30, 0.60], ['Long life milk 1L', 0.95, 1.40], ['Maheu 500ml', 0.35, 0.70], ['Instant coffee 100g', 2.80, 4.10]],
        'Bakery' => [['White bread', 0.75, 1.00], ['Brown bread', 0.80, 1.10], ['Buns 6 pack', 0.90, 1.50], ['Biscuits 200g', 0.55, 0.95]],
        'Household' => [['Washing powder 1kg', 1.80, 2.70], ['Bath soap', 0.50, 0.85], ['Dishwashing liquid 750ml', 0.95, 1.55], ['Toilet tissue 9 pack', 2.60, 3.80], ['Candles 6 pack', 0.90, 1.45], ['Matches 10 pack', 0.40, 0.70]],
        'Toiletries' => [['Toothpaste 100ml', 0.90, 1.50], ['Petroleum jelly 250ml', 1.15, 1.85], ['Body lotion 400ml', 2.10, 3.30]],
        'Airtime & Misc' => [['AA batteries 4 pack', 1.20, 2.10], ['Ballpoint pens 10 pack', 0.80, 1.40], ['Umbrella', 3.00, 5.50], ['Souvenir mug', 2.00, 4.50]],
    ];

    public function run(Tenant $tenant): void
    {
        if (app()->isProduction()) {
            $this->command?->error('The demo seeder does not run in production.');

            return;
        }

        if (Shop::query()->where('code', self::SHOP_CODE)->exists()) {
            $this->command?->warn('Demo shop already exists. Run migrate:fresh --seed to rebuild it.');

            return;
        }

        mt_srand(2026);
        $today = CarbonImmutable::today();
        $end = CarbonImmutable::now();

        try {
            Carbon::setTestNow($today->subDays(120)->setTime(8, 0));

            $owner = app(ShopRegistrar::class)->register([
                'shop_name' => 'Demo Superette', 'phone' => '+263 77 000 0000', 'currency' => 'USD',
                'owner_name' => 'Olivia Owner', 'email' => 'owner@demo.test', 'username' => 'owner', 'password' => self::PASSWORD,
            ]);
            DB::table('shops')->where('id', $owner->shop_id)->update(['code' => self::SHOP_CODE]);

            $tenant->run($owner->shop_id, fn () => $this->trade($owner, $today, $end));
        } finally {
            Carbon::setTestNow();
            Auth::forgetUser();
        }

        for ($date = $today->subDays(89); $date->lte($today); $date = $date->addDay()) {
            app(SummaryService::class)->summarize($date);
        }

        $this->command?->info('Demo shop code '.self::SHOP_CODE.' · users owner, manager, cashier, cashier2, clerk · password '.self::PASSWORD);
    }

    private function trade(User $owner, CarbonImmutable $today, CarbonImmutable $end): void
    {
        Auth::setUser($owner);

        $main = Branch::query()->firstOrFail();
        $second = Branch::create(['name' => 'Market Branch', 'address' => '14 Market Road']);

        $staff = [];

        foreach ([['manager', 'Martin Manager', Role::Manager, $main], ['cashier', 'Chipo Cashier', Role::Cashier, $main], ['cashier2', 'Tendai Till', Role::Cashier, $second], ['clerk', 'Sam Stockclerk', Role::StockClerk, $main]] as [$username, $name, $role, $branch]) {
            [$user] = app(StaffService::class)->create($owner, ['name' => $name, 'username' => $username, 'role' => $role->value, 'branch_id' => $branch->id]);
            $user->forceFill(['password' => self::PASSWORD, 'must_change_password' => false])->saveQuietly();
            $staff[$username] = $user;
        }

        $suppliers = collect([['National Foods Wholesale', 4], ['Delta Distributors', 3], ['Harare Cash & Carry', 7]])
            ->map(fn (array $row): Supplier => Supplier::create(['name' => $row[0], 'lead_time_days' => $row[1], 'phone' => '+263 24 270 0000']));

        $inventory = app(InventoryService::class);
        $products = collect();
        $index = 0;

        foreach (self::CATALOGUE as $categoryName => $rows) {
            $category = Category::create(['name' => $categoryName]);

            foreach ($rows as [$name, $cost, $price]) {
                $index++;
                $dead = $index === 30;

                $products->push($inventory->createProduct($owner, [
                    'category_id' => $category->id,
                    'supplier_id' => $suppliers[$index % 3]->id,
                    'name' => $name,
                    'sku' => sprintf('DM-%03d', $index),
                    'barcode' => sprintf('600100%07d', $index),
                    'unit' => 'each',
                    'cost_price' => number_format($cost, 4, '.', ''),
                    'sell_price' => number_format($price, 2, '.', ''),
                    'tax_rate' => $categoryName === 'Bakery' ? '0.00' : '15.00',
                    'reorder_level' => '20',
                    'reorder_qty' => '80',
                ], [$main->id => $dead ? '25' : '160', $second->id => $dead ? '0' : '90']));
            }
        }

        $customers = collect(['Mrs Moyo', 'Mr Ncube', 'Sunrise School', 'Pastor Dube'])
            ->map(fn (string $name): Customer => Customer::create(['name' => $name, 'phone' => '+263 71 '.mt_rand(1000000, 9999999), 'credit_limit' => '500.00']));

        /* Lower product numbers sell far more often, giving a realistic ABC curve. */
        $pool = $products->take(29)->values()->flatMap(fn (Product $product, int $i) => array_fill(0, max(1, (int) round(40 / ($i % 11 + 1))), $product))->all();

        for ($date = $today->subDays(89); $date->lte($today); $date = $date->addDay()) {
            Carbon::setTestNow($date->setTime(7, 0)->min($end));

            if ($date->dayOfWeek === 1 && $date->lt($today->subDays(24))) {
                $this->restock($staff['manager'], [$main, $second], $products->take(29));
            }

            if (mt_rand(1, 12) === 1) {
                $product = $products[mt_rand(0, 28)];

                if (StockLevel::query()->where('product_id', $product->id)->where('branch_id', $main->id)->value('quantity') >= 3) {
                    Auth::setUser($staff['clerk']);
                    $inventory->adjust($staff['clerk'], $product, $main->id, StockMovementType::Damage, (string) mt_rand(1, 3), mt_rand(0, 1) ? 'Expired' : 'Damaged in store');
                }
            }

            $this->shift($staff['cashier'], $staff['manager'], $main, $date, $end, $pool, $customers->all(), mt_rand(8, 16));
            $this->shift($staff['cashier2'], $staff['manager'], $second, $date, $end, $pool, $customers->all(), mt_rand(4, 9));
        }
    }

    private function restock(User $manager, array $branches, $products): void
    {
        Auth::setUser($manager);
        $purchases = app(PurchaseService::class);

        foreach ($branches as $branch) {
            $levels = StockLevel::query()->where('branch_id', $branch->id)->pluck('quantity', 'product_id');

            foreach ($products->filter(fn (Product $product): bool => ($levels[$product->id] ?? 0) < 60)->groupBy('supplier_id') as $supplierId => $group) {
                $order = $purchases->create($manager, [
                    'branch_id' => $branch->id,
                    'supplier_id' => $supplierId,
                    'items' => $group->map(fn (Product $product): array => ['product_id' => $product->id, 'quantity' => '100', 'unit_cost' => $product->cost_price])->values()->all(),
                ]);
                $purchases->receive($manager, $order, $order->items()->pluck('quantity_ordered', 'id')->all());
            }
        }
    }

    private function shift(User $cashier, User $manager, Branch $branch, CarbonImmutable $date, CarbonImmutable $end, array $pool, array $customers, int $saleCount): void
    {
        $opened = $date->setTime(8, 0);

        if ($opened->gt($end)) {
            return;
        }

        Auth::setUser($cashier);
        Carbon::setTestNow($opened);
        $registers = app(RegisterService::class);
        $session = $registers->open($cashier, $branch->id, '50.00');
        $times = collect(range(1, $saleCount))->map(fn () => $opened->addMinutes(mt_rand(5, 600)))->filter(fn ($time) => $time->lte($end))->sort();

        foreach ($times as $number => $time) {
            Carbon::setTestNow($time);
            $levels = StockLevel::query()->where('branch_id', $branch->id)->pluck('quantity', 'product_id');
            $items = [];
            $total = 0;

            foreach (range(1, mt_rand(1, 5)) as $line) {
                $product = $pool[mt_rand(0, count($pool) - 1)];
                $quantity = mt_rand(1, 3);

                if (isset($items[$product->id]) || ($levels[$product->id] ?? 0) < $quantity) {
                    continue;
                }

                $gross = Money::cents($product->sell_price) * $quantity;
                $discount = mt_rand(1, 15) === 1 ? intdiv($gross * 5, 100) : 0;
                $items[$product->id] = ['product_id' => $product->id, 'quantity' => (string) $quantity, 'discount' => Money::fromCents($discount)];
                $total += $gross - $discount;
            }

            if ($items === []) {
                continue;
            }

            $roll = mt_rand(1, 100);
            $customer = null;
            $method = match (true) {
                $roll <= 55 => PaymentMethod::Cash,
                $roll <= 72 => PaymentMethod::MobileMoney,
                $roll <= 90 => PaymentMethod::Card,
                $roll <= 96 => PaymentMethod::Bank,
                default => PaymentMethod::Credit,
            };

            if ($method === PaymentMethod::Credit) {
                $customer = Customer::query()->find($customers[mt_rand(0, count($customers) - 1)]->id);

                if (Money::cents($customer->balance) + $total > Money::cents($customer->credit_limit)) {
                    [$customer, $method] = [null, PaymentMethod::Cash];
                }
            }

            $sale = app(SaleService::class)->checkout($cashier, [
                'token' => "seed-{$session->id}-{$number}",
                'customer_id' => $customer?->id,
                'items' => array_values($items),
                'payments' => [[
                    'method' => $method->value,
                    'amount' => Money::fromCents($method === PaymentMethod::Cash ? (int) (ceil($total / 500) * 500) : $total),
                    'reference' => $method === PaymentMethod::MobileMoney ? 'MP'.mt_rand(100000, 999999) : null,
                ]],
            ]);

            if (mt_rand(1, 70) === 1) {
                Auth::setUser($manager);
                app(SaleService::class)->void($manager, $sale, 'Customer returned the goods');
                Auth::setUser($cashier);
            }
        }

        Carbon::setTestNow($date->setTime(18, 30)->min($end));
        $expected = Money::cents($registers->expectedCash($session));
        $variance = mt_rand(1, 10) === 1 ? [-500, -200, -100, 100, 300][mt_rand(0, 4)] : 0;
        $registers->close($cashier, $session, Money::fromCents($expected + $variance));
    }
}
