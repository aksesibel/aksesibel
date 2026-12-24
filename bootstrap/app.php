<?php

use App\Http\Middleware\EnsureActiveAccount;
use App\Http\Middleware\EnsureKnownRole;
use App\Http\Middleware\EnsureUserHasRole;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Vercel meneruskan request lewat proxy HTTPS; tanpa ini URL aset jadi http://.
        if (env('TRUST_ALL_PROXIES', false)) {
            $middleware->trustProxies(at: '*');
        }
        $middleware->web(append: [EnsureActiveAccount::class]);
        $middleware->alias([
            'known-role' => EnsureKnownRole::class,
            'role' => EnsureUserHasRole::class,
        ]);
        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn () => route('account'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
