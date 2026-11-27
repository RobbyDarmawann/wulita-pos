<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class ForbidGuard
{
    public function handle(Request $request, Closure $next, string $forbiddenGuard): Response
    {
        // Tolak akses silang antar-aktor (staf vs member) dengan 403 di server (K1, K15).
        if (Auth::guard($forbiddenGuard)->check()) {
            abort(403);
        }

        return $next($request);
    }
}
