<?php

namespace App\Listeners;

use App\Models\LoginActivity;
use App\Models\Shop;
use App\Models\User;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Support\Str;

/** Discovered automatically through the typed handle* methods. */
class RecordLoginActivity
{
    public function handleLogin(Login $event): void
    {
        $this->forUser('login', $event->user);
        User::query()->whereKey($event->user->getAuthIdentifier())->toBase()->update(['last_login_at' => now()]);
    }

    public function handleLogout(Logout $event): void
    {
        if ($event->user !== null) {
            $this->forUser('logout', $event->user);
        }
    }

    public function handleLockout(Lockout $event): void
    {
        $code = strtoupper((string) $event->request->input('shop_code'));
        $shop = Shop::query()->where('code', $code)->first();
        $username = (string) $event->request->input('username');
        $user = $shop === null ? null : User::query()->where('shop_id', $shop->id)->where('username', $username)->first();

        $this->record('lockout', $shop?->id, $user?->id, $username);
    }

    public function record(string $event, ?int $shopId, ?int $userId, ?string $username): void
    {
        LoginActivity::create([
            'shop_id' => $shopId,
            'user_id' => $userId,
            'event' => $event,
            'username' => $username === null ? null : Str::limit($username, 47),
            'ip_address' => request()->ip(),
            'user_agent' => Str::limit((string) request()->userAgent(), 250),
        ]);
    }

    private function forUser(string $event, mixed $user): void
    {
        $this->record($event, $user->shop_id, $user->getAuthIdentifier(), $user->username);
    }
}
