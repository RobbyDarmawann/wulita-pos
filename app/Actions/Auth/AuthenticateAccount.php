<?php

declare(strict_types=1);

namespace App\Actions\Auth;

use App\Models\Member;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

// Memusatkan autentikasi terpadu tiga peran dan RateLimiter satu pintu agar controller tetap tipis (K12, K18).
class AuthenticateAccount
{
    private const MAX_ATTEMPTS = 5;

    private const DECAY_SECONDS = 60;

    public function execute(string $identifier, string $password, string $ip): string
    {
        $normalized = trim($identifier);
        $key = $this->throttleKey($normalized, $ip);

        if (RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS)) {
            throw ValidationException::withMessages([
                'identifier' => __('auth.throttle', ['seconds' => RateLimiter::availableIn($key)]),
            ]);
        }

        $staff = User::query()->where('username', $normalized)->first();

        // Bila username staf ditemukan, percobaan dibatasi hanya pada akun staf itu tanpa jatuh ke member.
        if ($staff !== null) {
            return $this->attemptStaff($staff, $password, $key);
        }

        return $this->attemptMember($normalized, $password, $key);
    }

    private function attemptStaff(User $staff, string $password, string $key): string
    {
        $validPassword = Hash::check($password, $staff->password);

        // Pesan gagal akun nonaktif dan sandi salah disamakan agar keberadaan/status akun tidak bocor (K18).
        if (! $staff->is_active || ! $validPassword) {
            $this->failAttempt($key);
        }

        Auth::guard('web')->login($staff);
        RateLimiter::clear($key);

        return $staff->role->homeRoute();
    }

    private function attemptMember(string $phone, string $password, string $key): string
    {
        $member = Member::query()->where('phone', $phone)->first();

        if ($member === null || ! Hash::check($password, $member->password)) {
            $this->failAttempt($key);
        }

        Auth::guard('member')->login($member);
        RateLimiter::clear($key);

        return 'member.beranda';
    }

    private function failAttempt(string $key): never
    {
        RateLimiter::hit($key, self::DECAY_SECONDS);

        throw ValidationException::withMessages(['identifier' => __('auth.failed')]);
    }

    private function throttleKey(string $identifier, string $ip): string
    {
        return 'unified-login:' . Str::transliterate(Str::lower($identifier)) . '|' . $ip;
    }
}
