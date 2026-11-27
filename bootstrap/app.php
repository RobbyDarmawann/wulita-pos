<?php

use App\Http\Middleware\EnsureUserHasRole;
use App\Http\Middleware\ForbidGuard;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'role' => EnsureUserHasRole::class,
            'forbid_guard' => ForbidGuard::class,
        ]);

        // Jalankan ForbidGuard sesudah StartSession tetapi sebelum Authenticate agar lintas-guard menghasilkan 403.
        $middleware->prependToPriorityList(AuthenticatesRequests::class, ForbidGuard::class);

        $middleware->redirectGuestsTo(
            fn (Request $request) => $request->is('member', 'member/*')
                ? route('member.login')
                : route('login'),
        );

        $middleware->redirectUsersTo(
            fn () => Auth::guard('member')->check()
                ? route('member.beranda')
                : route('home'),
        );
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
