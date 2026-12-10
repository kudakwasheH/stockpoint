<?php

namespace App\Providers;

use App\Models\User;
use App\Support\Tenant;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(Tenant::class);
    }

    public function boot(): void
    {
        Model::preventLazyLoading(! $this->app->isProduction());

        /* Config-driven permissions. Abilities not listed in config fall through to normal gates. */
        Gate::before(fn (User $user, string $ability): ?bool => in_array($ability, config('pos.permissions'), true)
            ? $user->hasPermission($ability)
            : null);

        Password::defaults(fn (): Password => Password::min(8)->mixedCase()->numbers());

        RateLimiter::for('checkout', fn (Request $request): Limit => Limit::perMinute(60)->by($request->user()?->id ?: $request->ip()));
        RateLimiter::for('register', fn (Request $request): Limit => Limit::perHour(10)->by($request->ip()));

        if ($this->app->isProduction()) {
            URL::forceScheme('https');
        }
    }
}
