<?php

namespace App\Http\Controllers\Auth;

use App\Actions\Auth\AuthenticateStaff;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\StaffLoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class StaffLoginController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(StaffLoginRequest $request, AuthenticateStaff $authenticateStaff): RedirectResponse
    {
        $validated = $request->validated();
        $authenticateStaff->execute($validated['username'], $validated['password'], (string) $request->ip());

        // ID sesi baru sesudah login mencegah session fixation (K18).
        $request->session()->regenerate();

        return redirect()->route($request->user()->role->homeRoute());
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
