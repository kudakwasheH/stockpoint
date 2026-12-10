<?php

use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\Shop;
use App\Models\User;

$signUp = [
    'shop_name' => 'Corner Store', 'phone' => '+263 77 123 4567', 'currency' => 'ZWG', 'owner_name' => 'Rudo Owner',
    'email' => 'rudo@example.com', 'username' => 'Rudo', 'password' => 'Secret123', 'password_confirmation' => 'Secret123',
];

test('registering creates the shop, main branch and owner and shows the shop code', function () use ($signUp) {
    $this->post('/register', $signUp)->assertRedirect(route('welcome'));

    $shop = Shop::sole();
    $owner = User::sole();

    expect($shop->code)->toHaveLength(6)
        ->and($shop->branches()->sole()->name)->toBe('Main Branch')
        ->and($owner->role)->toBe(Role::Owner)
        ->and($owner->username)->toBe('rudo')
        ->and(AuditLog::where('event', 'shop.registered')->sole()->user_id)->toBe($owner->id);

    $this->assertAuthenticatedAs($owner);
    $this->get('/welcome')->assertOk()->assertSee($shop->code)->assertSee('0 staff added');
});

test('registration rejects unsupported currencies and weak passwords', function () use ($signUp) {
    $this->post('/register', ['currency' => 'JPY', 'password' => 'abc', 'password_confirmation' => 'abc'] + $signUp)
        ->assertSessionHasErrors(['currency', 'password']);

    expect(Shop::count())->toBe(0);
});
