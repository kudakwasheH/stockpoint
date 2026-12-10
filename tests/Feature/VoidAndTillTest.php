<?php

use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\Customer;
use App\Services\RegisterService;
use App\Services\SaleService;

beforeEach(function () {
    ['shop' => $this->shop, 'branch' => $this->branch, 'owner' => $this->owner] = makeShop();
    $this->cashier = member($this->shop, Role::Cashier, $this->branch);
    $this->manager = member($this->shop, Role::Manager, $this->branch);
    $this->product = stockedProduct($this->owner, $this->branch);
    $this->till = openTill($this->cashier, $this->branch);
});

test('voiding restores stock, reverses credit and keeps the sale on record', function () {
    $customer = Customer::factory()->create(['shop_id' => $this->shop->id]);
    $sale = app(SaleService::class)->checkout($this->cashier, cart($this->product, '4', [['method' => 'credit', 'amount' => '40.00']], [], ['customer_id' => $customer->id]));

    $this->actingAs($this->manager)->post("/sales/{$sale->id}/void", ['reason' => ''])->assertSessionHasErrors('reason');
    $this->post("/sales/{$sale->id}/void", ['reason' => 'Wrong item'])->assertSessionHasNoErrors();

    $log = AuditLog::where('event', 'sale.voided')->sole();

    expect($sale->fresh()->status)->toBe('voided')
        ->and(onHand($this->product, $this->branch))->toBe(20.0)
        ->and($customer->fresh()->balance)->toBe('0.00')
        ->and($log->user_id)->toBe($this->manager->id)
        ->and($log->new_values)->toMatchArray(['reason' => 'Wrong item', 'original_cashier_id' => $this->cashier->id]);

    $this->post("/sales/{$sale->id}/void", ['reason' => 'Again'])->assertSessionHasErrors('reason');
    expect(onHand($this->product, $this->branch))->toBe(20.0);
});

test('cashiers cannot void and only see their own sales', function () {
    $other = member($this->shop, Role::Cashier, $this->branch);
    $sale = app(SaleService::class)->checkout($this->cashier, cart($this->product, '1', [cash('10.00')]));

    $this->actingAs($this->cashier)->post("/sales/{$sale->id}/void", ['reason' => 'Oops'])->assertForbidden();
    $this->actingAs($other)->get("/sales/{$sale->id}")->assertNotFound();
    $this->get('/sales')->assertOk()->assertDontSee($sale->number);
    $this->actingAs($this->manager)->get('/sales')->assertSee($sale->number);
});

test('closing a till is blind and stores the variance', function () {
    app(SaleService::class)->checkout($this->cashier, cart($this->product, '2', [cash('50.00')]));
    app(SaleService::class)->checkout($this->cashier, cart($this->product, '1', [['method' => 'card', 'amount' => '10.00']]));

    $this->actingAs($this->cashier)->get("/register-sessions/{$this->till->id}")->assertOk()->assertDontSee('USD 70.00')->assertDontSee('Expected cash');

    /* Expected: 50 float + 20 cash kept. Counted 65 is 5 short. */
    $this->post("/register-sessions/{$this->till->id}/close", ['counted_cash' => '65.00'])->assertRedirect();

    expect($this->till->fresh())
        ->expected_cash->toBe('70.00')
        ->variance->toBe('-5.00')
        ->status->toBe('closed')
        ->and(AuditLog::where('event', 'register.variance')->where('user_id', $this->cashier->id)->exists())->toBeTrue();
});

test('a person can only have one open till', function () {
    $this->actingAs($this->cashier)->post('/register-sessions', ['branch_id' => $this->branch->id, 'opening_float' => '10'])
        ->assertSessionHasErrors('opening_float');
});

test('an account payment in cash counts towards the till', function () {
    $customer = Customer::factory()->create(['shop_id' => $this->shop->id]);
    app(SaleService::class)->checkout($this->cashier, cart($this->product, '3', [['method' => 'credit', 'amount' => '30.00']], [], ['customer_id' => $customer->id]));
    openTill($this->manager, $this->branch, '0.00');

    $this->actingAs($this->manager)->post("/customers/{$customer->id}/payments", ['method' => 'cash', 'amount' => '12.00'])->assertSessionHasNoErrors();
    $this->post("/customers/{$customer->id}/payments", ['method' => 'cash', 'amount' => '100.00'])->assertSessionHasErrors('amount');

    expect($customer->fresh()->balance)->toBe('18.00')
        ->and(app(RegisterService::class)->expectedCash(app(RegisterService::class)->openSessionFor($this->manager)))->toBe('12.00');
});
