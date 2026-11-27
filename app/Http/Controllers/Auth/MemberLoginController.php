<?php

namespace App\Http\Controllers\Auth;

use App\Actions\Auth\AuthenticateMember;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\MemberLoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class MemberLoginController extends Controller
{
    public function create(): View
    {
        return view('auth.member-login');
    }

    public function store(
        MemberLoginRequest $request,
        AuthenticateMember $authenticateMember,
    ): RedirectResponse {
        $validated = $request->validated();
        $authenticateMember->execute(
            $validated['phone'],
            $validated['password'],
            (string) $request->ip(),
        );

        // ID sesi baru sesudah login mencegah session fixation (K18).
        $request->session()->regenerate();

        return redirect()->route('member.beranda');
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('member')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('member.login');
    }
}
