<?php

namespace App\Http\Middleware;

use App\Enums\Role;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasRole
{
    public function handle(Request $request, Closure $next, string $role): Response
    {
        $user = $request->user();

        // Peran dicek di server; menyembunyikan menu saja bukan perlindungan (K1).
        if ($user === null || ! $user->is_active || $user->role !== Role::from($role)) {
            abort(403);
        }

        return $next($request);
    }
}
