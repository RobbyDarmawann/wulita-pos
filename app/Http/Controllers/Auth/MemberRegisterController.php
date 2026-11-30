<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Actions\Member\RegisterMember;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\MemberSelfRegisterRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class MemberRegisterController extends Controller
{
    public function create(): View
    {
        return view('auth.member-register');
    }

    public function store(
        MemberSelfRegisterRequest $request,
        RegisterMember $registerMember,
    ): RedirectResponse {
        $member = $registerMember->execute(
            $request->validated(),
            revealDuplicateOwner: false,
            phoneErrorKey: 'phone',
            throttleIp: (string) $request->ip(),
        );

        Auth::guard('member')->login($member);

        // ID sesi baru sesudah login otomatis mencegah session fixation (K18).
        $request->session()->regenerate();
        $request->session()->flash(
            'member_welcome',
            "Pendaftaran berhasil. Akun member {$member->name} aktif dengan kode {$member->member_code}.",
        );

        return redirect()->route('member.beranda');
    }
}
