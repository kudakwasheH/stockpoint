<?php

use App\Enums\Role;
use App\Models\Customer;
use App\Models\Supplier;
use App\Services\PurchaseService;
use App\Services\SaleService;

beforeEach(function () {
    $this->mine = makeShop();
    $this->theirs = makeShop();
});

test('changing an id in the url never loads another shop\'s record', function () {
    ['owner' => $other, 'branch' => $branch, 'shop' => $shop] = $this->theirs;
    $product = stockedProduct($other, $branch);
    $till = openTill($other, $branch);
    $sale = app(SaleService::class)->checkout($other, cart($product, '1', [cash('10.00')]));
    $customer = Customer::factory()->create(['shop_id' => $shop->id]);
    $supplier = Supplier::factory()->create(['shop_id' => $shop->id]);
    $order = app(PurchaseService::class)->create($other, ['branch_id' => $branch->id, 'supplier_id' => $supplier->id, 'items' => [['product_id' => $product->id, 'quantity' => '1', 'unit_cost' => '5']]]);
    $staff = member($shop, Role::Cashier, $branch);

    $this->actingAs($this->mine['owner']);

    foreach ([
        "/products/{$product->id}/edit", "/sales/{$sale->id}", "/sales/{$sale->id}/receipt", "/register-sessions/{$till->id}",
        "/customers/{$customer->id}", "/suppliers/{$supplier->id}/edit", "/purchases/{$order->id}", "/staff/{$staff->id}",
    ] as $url) {
        $this->get($url)->assertNotFound();
    }

    $this->post("/sales/{$sale->id}/void", ['reason' => 'Not mine'])->assertNotFound();
    $this->delete("/products/{$product->id}")->assertNotFound();
});

test('another shop\'s ids are rejected by validation', function () {
    ['owner' => $owner, 'branch' => $branch] = $this->mine;
    $foreign = stockedProduct($this->theirs['owner'], $this->theirs['branch']);
    openTill($owner, $branch);

    $this->actingAs($owner)->postJson('/pos/checkout', cart($foreign, '1', [cash('10.00')]))
        ->assertJsonValidationErrors('items.0.product_id');

    $this->post('/staff', ['name' => 'A', 'username' => 'abc', 'role' => 'cashier', 'branch_id' => $this->theirs['branch']->id])
        ->assertSessionHasErrors('branch_id');

    expect(onHand($foreign, $this->theirs['branch']))->toBe(20.0);
});

test('lists only contain the signed-in shop\'s rows', function () {
    stockedProduct($this->theirs['owner'], $this->theirs['branch'], '5', ['name' => 'Secret Widget']);

    $this->actingAs($this->mine['owner'])->get('/products')->assertOk()->assertDontSee('Secret Widget');
    $this->get('/stock/movements')->assertDontSee('Secret Widget');
});
