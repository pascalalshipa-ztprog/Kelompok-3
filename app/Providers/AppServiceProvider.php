<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::define('admin-area', static fn (User $user): bool => $user->isAdmin());
        Gate::define('user-area', static fn (User $user): bool => ! $user->isAdmin());

        RateLimiter::for('login', static function (Request $request): Limit {
            $identity = $request->input('identity');
            $normalizedIdentity = is_string($identity)
                ? Str::transliterate(Str::lower(trim($identity)))
                : '';

            return Limit::perMinute(5)->by(
                'login:'.hash('sha256', $normalizedIdentity.'|'.$request->ip()),
            );
        });

        RateLimiter::for('api', static function (Request $request): Limit {
            $userId = $request->user()?->getAuthIdentifier();
            $key = $userId === null ? 'ip:'.$request->ip() : 'user:'.$userId;

            return Limit::perMinute(60)->by('api:'.hash('sha256', $key));
        });

        RateLimiter::for('api-login', static function (Request $request): Limit {
            $identity = $request->input('identity');
            $normalizedIdentity = is_string($identity)
                ? Str::transliterate(Str::lower(trim($identity)))
                : '';

            return Limit::perMinute(5)->by(
                'api-login:'.hash('sha256', $normalizedIdentity.'|'.$request->ip()),
            );
        });

        RateLimiter::for('api-password-reset', static function (Request $request): Limit {
            $email = $request->input('email');
            $normalizedEmail = is_string($email)
                ? Str::lower(trim($email))
                : '';

            return Limit::perMinute(5)->by(
                'api-password-reset:'.hash('sha256', $normalizedEmail.'|'.$request->ip()),
            );
        });

        RateLimiter::for('complaint-create-ip', static function (Request $request): Limit {
            return Limit::perHour(10)->by(
                'complaint-create-ip:'.hash('sha256', $request->ip()),
            );
        });

        if (app()->isProduction()) {
            URL::forceScheme('https');
        }
    }
}
