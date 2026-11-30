<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Actions\Auth\AuthenticateAccount;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(
        LoginRequest $request,
        AuthenticateAccount $authenticateAccount,
    ): RedirectResponse {
        $validated = $request->validated();
        $targetRoute = $authenticateAccount->execute(
            $validated['identifier'],
            $validated['password'],
            (string) $request->ip(),
        );

        // ID sesi baru sesudah login mencegah session fixation (K18).
        $request->session()->regenerate();

        return redirect()->route($targetRoute);
    }

    public function destroyStaff(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    public function destroyMember(Request $request): RedirectResponse
    {
        Auth::guard('member')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
