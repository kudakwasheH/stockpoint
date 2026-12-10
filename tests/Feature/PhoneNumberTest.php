<?php

use App\Models\Customer;

test('phone numbers are stored in international format', function (string $typed, string $stored) {
    ['owner' => $owner] = makeShop();

    $this->actingAs($owner)->post('/customers', ['name' => 'Moyo', 'phone' => $typed])->assertSessionHasNoErrors();

    expect(Customer::sole()->phone)->toBe($stored);
})->with([
    'spaced' => ['+263 77 123 4567', '+263771234567'],
    'punctuated with 00 prefix' => ['00 44 (20) 7946-0958', '+442079460958'],
    'trunk zero in brackets' => ['+263 (0) 77 123 4567', '+263771234567'],
]);

test('numbers without a country code are rejected', function (string $typed) {
    ['owner' => $owner] = makeShop();

    $this->actingAs($owner)->post('/customers', ['name' => 'Moyo', 'phone' => $typed])->assertSessionHasErrors('phone');
    $this->post('/suppliers', ['name' => 'Depot', 'phone' => $typed, 'lead_time_days' => 3])->assertSessionHasErrors('phone');
    $this->put('/settings', ['name' => 'Shop', 'phone' => $typed, 'currency' => 'USD'])->assertSessionHasErrors('phone');
})->with(['0771234567', '263771234567', '+0771234567', '+263 77', '+263 77 abc 4567', '+1234567890123456']);

test('a customer can be found by the local form of their number', function () {
    ['shop' => $shop, 'owner' => $owner] = makeShop();
    Customer::factory()->create(['shop_id' => $shop->id, 'name' => 'Mrs Dube', 'phone' => '+263771234567']);

    $this->actingAs($owner)->get('/customers?q=077+123')->assertSee('Mrs Dube');
    $this->getJson('/pos/customers?q=0771234567')->assertJsonPath('0.name', 'Mrs Dube');
});
