<?php

use App\Http\Middleware\EnsureUserHasPermission;
// use App\Http\Middleware\EnsureUserWithinGeoFence;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/dev.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'permission' => EnsureUserHasPermission::class,
            // 'geo.fence' => EnsureUserWithinGeoFence::class,
        ]);

        $isVercel = filter_var(env('VERCEL', false), FILTER_VALIDATE_BOOLEAN);
        $trustedProxies = env('TRUSTED_PROXIES');
        $trustedProxies = $trustedProxies === null
            ? ($isVercel ? '*' : ['127.0.0.1', '::1'])
            : ($trustedProxies === '*' ? '*' : array_filter(array_map('trim', explode(',', $trustedProxies))));

        $middleware->trustProxies(
            at: $trustedProxies,
            headers: Request::HEADER_X_FORWARDED_FOR
                | Request::HEADER_X_FORWARDED_HOST
                | Request::HEADER_X_FORWARDED_PROTO,
        );
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
