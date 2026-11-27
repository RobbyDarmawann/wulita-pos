<?php

declare(strict_types=1);

namespace App\Actions\Auth;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

// Memusatkan batas percobaan dan pencocokan akun staf aktif agar controller login tetap tipis.
class AuthenticateStaff
{
    private const MAX_ATTEMPTS = 5;

    private const DECAY_SECONDS = 60;

    public function execute(string $username, string $password, string $ip): void
    {
        $key = $this->throttleKey($username, $ip);

        if (RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS)) {
            throw ValidationException::withMessages([
                'username' => __('auth.throttle', ['seconds' => RateLimiter::availableIn($key)]),
            ]);
        }

        // Akun nonaktif ditolak dengan pesan yang sama agar status akun tidak bocor (K18).
        $credentials = ['username' => $username, 'password' => $password, 'is_active' => true];

        if (! Auth::attempt($credentials)) {
            RateLimiter::hit($key, self::DECAY_SECONDS);

            throw ValidationException::withMessages(['username' => __('auth.failed')]);
        }

        RateLimiter::clear($key);
    }

    private function throttleKey(string $username, string $ip): string
    {
        return Str::transliterate(Str::lower($username)) . '|' . $ip;
    }
}
