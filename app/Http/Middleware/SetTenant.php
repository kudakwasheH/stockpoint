<?php

namespace App\Http\Middleware;

use App\Support\Tenant;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Binds the signed-in user's shop. It is placed before SubstituteBindings in the
 * middleware priority list, so route-model binding only ever finds that shop's rows.
 */
class SetTenant
{
    public function __construct(private Tenant $tenant) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null) {
            return $next($request);
        }

        $this->tenant->set($user->shop_id);
        $user->loadMissing(['shop', 'branch']);

        if (! $user->is_active || $user->shop->isSuspended()) {
            $message = $user->is_active ? 'This shop has been suspended.' : 'Your account has been deactivated.';

            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            $this->tenant->set(null);

            return $request->expectsJson()
                ? response()->json(['message' => $message], 401)
                : redirect()->route('login')->withErrors(['username' => $message]);
        }

        try {
            return $next($request);
        } finally {
            $this->tenant->set(null);
        }
    }
}
