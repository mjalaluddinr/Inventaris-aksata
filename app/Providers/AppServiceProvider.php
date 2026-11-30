<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        RateLimiter::for('login', static function (Request $request): Limit {
            $username = $request->input('username');
            $normalizedUsername = is_string($username) ? Str::lower($username) : '';

            // ASVS 6.3.1: Limit repeated credential attempts by username and client IP.
            return Limit::perMinute(5)->by(
                Str::transliterate($normalizedUsername.'|'.$request->ip()),
            );
        });

        // ASVS V8.3.1: enforce user-portal access on the trusted server side.
        Gate::define('access-user-portal', static fn (User $user): bool => $user->role === 'peminjam'
            && $user->is_active);
    }
}
