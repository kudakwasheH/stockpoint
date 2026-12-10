<?php

use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\LoginActivity;
use App\Models\User;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Event;

test('new staff get a one-time temporary password and must change it before doing anything', function () {
    ['shop' => $shop, 'branch' => $branch, 'owner' => $owner] = makeShop();

    $this->actingAs($owner)
        ->post('/staff', ['name' => 'Chipo', 'username' => 'chipo', 'role' => 'cashier', 'branch_id' => $branch->id])
        ->assertRedirect(route('staff.credentials'));

    $password = session('credentials.password');
    $this->get('/staff/credentials')->assertOk()->assertSee($password)->assertSee($shop->code);
    $this->get('/staff/credentials')->assertRedirect(route('staff.index'));

    $this->post('/logout');
    Auth::forgetGuards();

    $this->post('/login', ['shop_code' => $shop->code, 'username' => 'chipo', 'password' => $password])
        ->assertRedirect(route('password.change'));
    $this->get('/pos')->assertRedirect(route('password.change'));

    $this->put('/password/change', ['current_password' => $password, 'password' => 'MyOwnPass1', 'password_confirmation' => 'MyOwnPass1'])
        ->assertRedirect(route('pos.index'));
    $this->get('/pos')->assertOk();

    $chipo = User::where('username', 'chipo')->sole();
    expect(AuditLog::where('event', 'password.changed')->where('user_id', $chipo->id)->exists())->toBeTrue()
        ->and(AuditLog::all()->toJson())->not->toContain($password)->not->toContain($chipo->password);
});

test('managers can only create cashiers and stock clerks', function () {
    ['shop' => $shop, 'branch' => $branch] = makeShop();
    $manager = member($shop, Role::Manager, $branch);

    $this->actingAs($manager)
        ->post('/staff', ['name' => 'Boss', 'username' => 'boss', 'role' => 'manager', 'branch_id' => $branch->id])
        ->assertSessionHasErrors('role');

    $this->post('/staff', ['name' => 'Clerk', 'username' => 'clerk', 'role' => 'stock_clerk', 'branch_id' => $branch->id])
        ->assertSessionHasNoErrors();
});

test('nobody can edit the owner or themselves through staff management', function () {
    ['shop' => $shop, 'branch' => $branch, 'owner' => $owner] = makeShop();
    $manager = member($shop, Role::Manager, $branch);

    $this->actingAs($manager)->post("/staff/{$owner->id}/toggle")->assertForbidden();
    $this->actingAs($manager)->post("/staff/{$manager->id}/reset-password")->assertForbidden();
    $this->actingAs($owner)->get("/staff/{$owner->id}/edit")->assertForbidden();
});

test('the same username signs in to the right shop by shop code', function () {
    $first = makeShop();
    $second = makeShop();
    member($first['shop'], Role::Cashier, $first['branch'], ['username' => 'tino']);
    $wanted = member($second['shop'], Role::Cashier, $second['branch'], ['username' => 'tino']);

    $this->post('/login', ['shop_code' => strtolower($second['shop']->code), 'username' => 'tino', 'password' => 'Password123'])
        ->assertRedirect(route('pos.index'))
        ->assertCookie('shop_code', $second['shop']->code);

    $this->assertAuthenticatedAs($wanted);
    expect(LoginActivity::where('event', 'login')->sole()->user_id)->toBe($wanted->id);
});

test('five failed attempts lock the login and are recorded', function () {
    Event::fake([Lockout::class]);
    ['shop' => $shop, 'owner' => $owner] = makeShop();
    $attempt = ['shop_code' => $shop->code, 'username' => $owner->username, 'password' => 'wrong'];

    foreach (range(1, 5) as $try) {
        $this->post('/login', $attempt)->assertSessionHasErrors('username');
    }

    $this->post('/login', ['password' => 'Password123'] + $attempt)->assertSessionHasErrors('username');

    $this->assertGuest();
    Event::assertDispatched(Lockout::class);
    expect(LoginActivity::where('event', 'failed')->count())->toBe(5);
});

test('deactivated staff and suspended shops are signed out mid-session', function (Closure $revoke) {
    ['shop' => $shop, 'branch' => $branch] = makeShop();
    $cashier = member($shop, Role::Cashier, $branch);

    $this->post('/login', ['shop_code' => $shop->code, 'username' => $cashier->username, 'password' => 'Password123']);
    $this->get('/pos')->assertOk();

    $revoke($shop, $cashier);
    Auth::forgetGuards();

    $this->get('/pos')->assertRedirect(route('login'));
    $this->assertGuest();
})->with([
    'deactivated user' => [fn ($shop, $user) => $user->forceFill(['is_active' => false])->save()],
    'suspended shop' => [fn ($shop, $user) => $shop->forceFill(['status' => 'suspended'])->save()],
]);

test('each role lands on its own home screen and is kept out of others', function (Role $role, string $home) {
    ['shop' => $shop, 'branch' => $branch] = makeShop();
    $user = member($shop, $role, $branch);

    $this->actingAs($user)->get('/')->assertRedirect(route($home));
    $this->get(route($home))->assertOk();
    $this->get('/settings')->assertForbidden();
})->with([
    [Role::Manager, 'dashboard'],
    [Role::Cashier, 'pos.index'],
    [Role::StockClerk, 'stock.index'],
]);
