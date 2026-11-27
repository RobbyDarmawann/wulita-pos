<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class HomeController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        $staff = Auth::guard('web')->user();

        if ($staff instanceof User) {
            return redirect()->route($staff->role->homeRoute());
        }

        if (Auth::guard('member')->check()) {
            return redirect()->route('member.beranda');
        }

        return redirect()->route('login');
    }
}
