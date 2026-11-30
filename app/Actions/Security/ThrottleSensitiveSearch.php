<?php

declare(strict_types=1);

namespace App\Actions\Security;

use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

// Satu aturan batas pencarian data pribadi (30/menit per pengguna) untuk semua layar staf (K12).
class ThrottleSensitiveSearch
{
    private const MAX_ATTEMPTS = 30;

    private const DECAY_SECONDS = 60;

    public function execute(string $key, string $field, string $subject): void
    {
        if (RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS)) {
            $seconds = RateLimiter::availableIn($key);

            throw ValidationException::withMessages([
                $field => "Terlalu banyak pencarian {$subject}. Coba lagi dalam {$seconds} detik.",
            ]);
        }

        RateLimiter::hit($key, self::DECAY_SECONDS);
    }
}
