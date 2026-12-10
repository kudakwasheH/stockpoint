<?php

use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\Sale;
use App\Models\StockMovement;

beforeEach(function () {
    ['shop' => $this->shop, 'branch' => $this->branch, 'owner' => $this->owner] = makeShop();
    $this->cashier = member($this->shop, Role::Cashier, $this->branch);
    $this->product = stockedProduct($this->owner, $this->branch);
});

test('a sale reduces stock, writes the ledger and audit trail and numbers sales in order', function () {
    openTill($this->cashier, $this->branch);

    $this->actingAs($this->cashier)->postJson('/pos/checkout', cart($this->product, '3', [cash('50.00')]))
        ->assertCreated()
        ->assertJson(['number' => 'SAL-000001', 'total' => '30.00', 'change' => '20.00']);
    $this->postJson('/pos/checkout', cart($this->product, '1', [cash('10.00')]))->assertJson(['number' => 'SAL-000002']);

    $sale = Sale::with('payments')->firstWhere('number', 'SAL-000001');
    $movement = StockMovement::where('reference_id', $sale->id)->where('type', 'sale')->sole();

    expect(onHand($this->product, $this->branch))->toBe(16.0)
        ->and($movement->quantity)->toBe('-3.000')
        ->and($movement->balance_after)->toBe('17.000')
        ->and($movement->user_id)->toBe($this->cashier->id)
        ->and($sale->payments->sole()->amount)->toBe('30.00')
        ->and($sale->cost_total)->toBe('18.00')
        ->and(AuditLog::where('event', 'sale.completed')->where('user_id', $this->cashier->id)->count())->toBe(2);
});

test('tax-inclusive totals match the shelf price and tax is extracted from them', function () {
    openTill($this->cashier, $this->branch);
    $this->product->update(['sell_price' => '0.99']);

    /* 3 x 0.99 = 2.97, of which 15% tax is 0.39. */
    $this->actingAs($this->cashier)->postJson('/pos/checkout', cart($this->product, '3', [cash('2.97')]))
        ->assertCreated()->assertJson(['total' => '2.97', 'change' => '0.00']);

    expect(Sale::sole()->tax_total)->toBe('0.39');
});

test('tax-exclusive shops add tax on top', function () {
    $this->shop->forceFill(['tax_inclusive' => false])->save();
    openTill($this->cashier, $this->branch);

    $this->actingAs($this->cashier)->postJson('/pos/checkout', cart($this->product, '2', [cash('23.00')]))
        ->assertCreated()->assertJson(['total' => '23.00']);

    expect(Sale::sole()->tax_total)->toBe('3.00');
});

test('prices sent by the client are ignored', function () {
    openTill($this->cashier, $this->branch);

    $this->actingAs($this->cashier)
        ->postJson('/pos/checkout', cart($this->product, '1', [cash('10.00')], ['unit_price' => '0.01', 'price' => '0.01']))
        ->assertJson(['total' => '10.00']);
});

test('split payments are accepted but only cash may exceed the total', function () {
    openTill($this->cashier, $this->branch);
    $this->actingAs($this->cashier);

    $this->postJson('/pos/checkout', cart($this->product, '1', [['method' => 'card', 'amount' => '11.00']]))
        ->assertJsonValidationErrors('payments');
    $this->postJson('/pos/checkout', cart($this->product, '1', [cash('9.99')]))->assertJsonValidationErrors('payments');
    $this->postJson('/pos/checkout', cart($this->product, '1', [['method' => 'mobile_money', 'amount' => '10.00']]))
        ->assertJsonValidationErrors('payments');

    $this->postJson('/pos/checkout', cart($this->product, '2', [
        ['method' => 'mobile_money', 'amount' => '15.00', 'reference' => 'MP123'],
        cash('10.00'),
    ]))->assertCreated()->assertJson(['change' => '5.00']);

    expect(Sale::sole()->payments()->pluck('amount', 'method')->all())->toBe(['mobile_money' => '15.00', 'cash' => '5.00']);
});

test('submitting the same cart twice sells it once', function () {
    openTill($this->cashier, $this->branch);
    $payload = cart($this->product, '1', [cash('10.00')]);

    $this->actingAs($this->cashier)->postJson('/pos/checkout', $payload)->assertCreated();
    $this->postJson('/pos/checkout', $payload)->assertCreated();

    expect(Sale::count())->toBe(1)->and(onHand($this->product, $this->branch))->toBe(19.0);
});

test('a till must be open before selling', function () {
    $this->actingAs($this->cashier)->postJson('/pos/checkout', cart($this->product, '1', [cash('10.00')]))
        ->assertJsonValidationErrors('register');
});

test('selling more than is in stock is blocked and nothing is saved', function () {
    openTill($this->cashier, $this->branch);

    $this->actingAs($this->cashier)->postJson('/pos/checkout', cart($this->product, '21', [cash('210.00')]))
        ->assertJsonValidationErrors('stock');

    expect(Sale::count())->toBe(0)
        ->and(onHand($this->product, $this->branch))->toBe(20.0)
        ->and($this->shop->fresh()->next_sale_number)->toBe(1);
});

test('cashiers are held to the discount limit but managers are not', function () {
    $manager = member($this->shop, Role::Manager, $this->branch);
    openTill($this->cashier, $this->branch);
    openTill($manager, $this->branch);
    $heavy = fn () => cart($this->product, '1', [cash('8.00')], ['discount' => '2.00']);

    $this->actingAs($this->cashier)->postJson('/pos/checkout', $heavy())->assertJsonValidationErrors('discount');
    $this->postJson('/pos/checkout', cart($this->product, '1', [cash('9.00')], ['discount' => '1.00']))->assertCreated();
    $this->actingAs($manager)->postJson('/pos/checkout', $heavy())->assertCreated();
});

test('an on-account sale raises the customer balance within the credit limit', function () {
    $customer = Customer::factory()->create(['shop_id' => $this->shop->id, 'credit_limit' => '25.00']);
    openTill($this->cashier, $this->branch);
    $onAccount = fn () => cart($this->product, '2', [['method' => 'credit', 'amount' => '20.00']], [], ['customer_id' => $customer->id]);

    $this->actingAs($this->cashier)->postJson('/pos/checkout', $onAccount())->assertCreated();
    $this->postJson('/pos/checkout', $onAccount())->assertJsonValidationErrors('payments');

    expect($customer->fresh()->balance)->toBe('20.00');
});

test('product search returns an exact barcode match with branch stock', function () {
    openTill($this->cashier, $this->branch);

    $this->actingAs($this->cashier)->getJson('/pos/products?q='.$this->product->barcode)
        ->assertOk()->assertJsonPath('0.exact', true)->assertJsonPath('0.stock', 20);
});
