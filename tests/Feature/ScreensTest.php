<?php

use App\Models\Customer;
use App\Models\Supplier;
use App\Services\PurchaseService;
use App\Services\ReportService;
use App\Services\SaleService;

test('every screen renders for an owner with data on it', function () {
    ['shop' => $shop, 'branch' => $branch, 'owner' => $owner] = makeShop();
    $product = stockedProduct($owner, $branch);
    stockedProduct($owner, $branch, '0');
    $supplier = Supplier::factory()->create(['shop_id' => $shop->id]);
    $customer = Customer::factory()->create(['shop_id' => $shop->id]);
    $till = openTill($owner, $branch);
    $sale = app(SaleService::class)->checkout($owner, cart($product, '1', [['method' => 'credit', 'amount' => '10.00']], [], ['customer_id' => $customer->id]));
    app(SaleService::class)->checkout($owner, cart($product, '1', [cash('20.00')]));
    app(SaleService::class)->void($owner, $sale, 'Test void');
    $order = app(PurchaseService::class)->create($owner, ['branch_id' => $branch->id, 'supplier_id' => $supplier->id, 'items' => [['product_id' => $product->id, 'quantity' => '5', 'unit_cost' => '6']]]);

    $urls = [
        '/welcome', '/dashboard', '/settings', '/staff', '/staff/create', "/staff/{$owner->id}", '/branches', '/categories', '/suppliers', '/suppliers/create',
        "/suppliers/{$supplier->id}/edit", '/products', '/products/create', "/products/{$product->id}/edit", '/stock', '/stock?low=1', '/stock/movements',
        '/stock/adjust', '/stock/take', '/stock/transfer', '/purchases', '/purchases/create?suggest=1', "/purchases/{$order->id}", '/customers',
        '/customers/create', "/customers/{$customer->id}", "/customers/{$customer->id}/edit", '/pos', '/register-sessions', "/register-sessions/{$till->id}",
        '/sales', "/sales/{$sale->id}", "/sales/{$sale->id}/receipt", '/audit', '/audit/logins', '/password/change',
        ...array_map(fn (string $report): string => "/reports/{$report}", array_keys(ReportService::REPORTS)),
    ];

    $this->actingAs($owner);

    foreach ($urls as $url) {
        $this->get($url)->assertOk();
    }
});

test('guest screens render', function () {
    $this->get('/')->assertOk();
    $this->get('/login')->assertOk();
    $this->get('/register')->assertOk();
});
