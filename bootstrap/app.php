<?php

use App\Http\Middleware\EnsureUserHasRole;
use App\Http\Middleware\ForbidGuard;
use App\Models\User;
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

        $middleware->redirectGuestsTo(fn () => route('login'));

        $middleware->redirectUsersTo(function () {
            $staff = Auth::guard('web')->user();

            if ($staff instanceof User) {
                return route($staff->role->homeRoute());
            }

            if (Auth::guard('member')->check()) {
                return route('member.beranda');
            }

            return route('home');
        });
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
