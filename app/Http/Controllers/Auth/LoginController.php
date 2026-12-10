<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Listeners\RecordLoginActivity;
use App\Models\Shop;
use App\Models\User;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LoginController extends Controller
{
    private const MAX_ATTEMPTS = 5;

    private const DECAY_SECONDS = 300;

    public function create(Request $request): View
    {
        return view('auth.login', ['shopCode' => $request->cookie('shop_code')]);
    }

    public function store(Request $request, RecordLoginActivity $activity): RedirectResponse
    {
        $data = $request->validate([
            'shop_code' => ['required', 'string', 'size:6'],
            'username' => ['required', 'string', 'max:50'],
            'password' => ['required', 'string', 'max:200'],
        ]);

        $code = Str::upper($data['shop_code']);
        $username = Str::lower(trim($data['username']));
        $key = "login:{$code}|{$username}|{$request->ip()}";

        if (RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS)) {
            event(new Lockout($request));

            throw ValidationException::withMessages(['username' => 'Too many attempts. Try again in '.RateLimiter::availableIn($key).' seconds.']);
        }

        $shop = Shop::query()->where('code', $code)->first();

        if ($shop === null || ! Auth::validate(['shop_id' => $shop->id, 'username' => $username, 'password' => $data['password']])) {
            $this->reject($activity, $key, $shop, $username, 'These details do not match our records.');
        }

        $user = User::query()->where('shop_id', $shop->id)->where('username', $username)->firstOrFail();

        if (! $user->is_active || $shop->isSuspended()) {
            $this->reject($activity, $key, $shop, $username, $user->is_active ? 'This shop has been suspended.' : 'Your account has been deactivated.');
        }

        RateLimiter::clear($key);
        Auth::login($user);
        $request->session()->regenerate();
        Cookie::queue('shop_code', $shop->code, 60 * 24 * 365);

        return redirect($user->must_change_password ? route('password.change') : $user->homeUrl());
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    private function reject(RecordLoginActivity $activity, string $key, ?Shop $shop, string $username, string $message): never
    {
        RateLimiter::hit($key, self::DECAY_SECONDS);

        $userId = $shop === null ? null : User::query()->where('shop_id', $shop->id)->where('username', $username)->value('id');
        $activity->record('failed', $shop?->id, $userId, $username);

        throw ValidationException::withMessages(['username' => $message]);
    }
}
