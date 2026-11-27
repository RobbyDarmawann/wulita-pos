<?php

declare(strict_types=1);

namespace App\Actions\Auth;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

// Memusatkan batas percobaan dan autentikasi guard member agar controller login tetap tipis.
class AuthenticateMember
{
    private const MAX_ATTEMPTS = 5;

    private const DECAY_SECONDS = 60;

    public function execute(string $phone, string $password, string $ip): void
    {
        $key = $this->throttleKey($phone, $ip);

        if (RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS)) {
            throw ValidationException::withMessages([
                'phone' => __('auth.throttle', ['seconds' => RateLimiter::availableIn($key)]),
            ]);
        }

        // Pesan gagal disamakan agar status terdaftarnya nomor HP tidak bocor (K18).
        if (! Auth::guard('member')->attempt(['phone' => $phone, 'password' => $password])) {
            RateLimiter::hit($key, self::DECAY_SECONDS);

            throw ValidationException::withMessages(['phone' => __('auth.member_failed')]);
        }

        RateLimiter::clear($key);
    }

    private function throttleKey(string $phone, string $ip): string
    {
        return 'member-login:' . Str::transliterate(Str::lower($phone)) . '|' . $ip;
    }
}
