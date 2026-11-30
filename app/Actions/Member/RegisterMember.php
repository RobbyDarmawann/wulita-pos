<?php

declare(strict_types=1);

namespace App\Actions\Member;

use App\Enums\Level;
use App\Models\Member;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

// Memusatkan pembuatan member, kode unik WLT-XXXXXX, dan pembatasan pendaftaran mandiri (K12, K13).
class RegisterMember
{
    public const PUBLIC_DUPLICATE_PHONE_MESSAGE =
        'Nomor HP sudah terdaftar. Silakan masuk, atau hubungi kasir bila ini nomor Anda.';

    private const ALPHABET = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ';

    private const CODE_LENGTH = 6;

    private const MAX_SELF_ATTEMPTS = 5;

    private const DECAY_SECONDS = 60;

    /**
     * @param  array{name: string, phone: string, password: string}  $validated
     */
    public function execute(
        array $validated,
        bool $revealDuplicateOwner = true,
        string $phoneErrorKey = 'form.phone',
        ?string $throttleIp = null,
    ): Member {
        if ($throttleIp !== null) {
            $this->throttleSelfRegistration($validated['phone'], $throttleIp, $phoneErrorKey);
        }

        $this->ensurePhoneAvailable($validated['phone'], $revealDuplicateOwner, $phoneErrorKey);

        try {
            return DB::transaction(fn (): Member => $this->persistMember($validated));
        } catch (UniqueConstraintViolationException) {
            $this->throwDuplicateError($validated['phone'], $revealDuplicateOwner, $phoneErrorKey);
        }
    }

    private function throttleSelfRegistration(string $phone, string $ip, string $field): void
    {
        $key = 'member-register:' . Str::transliterate(Str::lower($phone)) . '|' . $ip;

        // Batas diperiksa dan dicatat sebelum kueri nomor HP agar enumerasi nomor ikut tertahan (K12).
        if (RateLimiter::tooManyAttempts($key, self::MAX_SELF_ATTEMPTS)) {
            $seconds = RateLimiter::availableIn($key);

            throw ValidationException::withMessages([
                $field => "Terlalu banyak percobaan pendaftaran. Coba lagi dalam {$seconds} detik.",
            ]);
        }

        RateLimiter::hit($key, self::DECAY_SECONDS);
    }

    private function ensurePhoneAvailable(string $phone, bool $revealOwner, string $errorKey): void
    {
        if (Member::query()->where('phone', $phone)->exists()) {
            $this->throwDuplicateError($phone, $revealOwner, $errorKey);
        }
    }

    /**
     * @param  array{name: string, phone: string, password: string}  $validated
     */
    private function persistMember(array $validated): Member
    {
        $member = new Member([
            'name' => $validated['name'],
            'phone' => $validated['phone'],
            'password' => $validated['password'],
        ]);
        $member->level = Level::Bronze;
        $member->points_balance = 0;
        $member->total_transactions = 0;
        $member->member_code = $this->generateUniqueCode();
        $member->save();

        return $member;
    }

    private function generateUniqueCode(): string
    {
        do {
            $code = $this->randomCode();
        } while (Member::query()->where('member_code', $code)->exists());

        return $code;
    }

    private function randomCode(): string
    {
        $maxIndex = strlen(self::ALPHABET) - 1;
        $suffix = '';

        for ($i = 0; $i < self::CODE_LENGTH; $i++) {
            $suffix .= self::ALPHABET[random_int(0, $maxIndex)];
        }

        return 'WLT-' . $suffix;
    }

    private function throwDuplicateError(string $phone, bool $revealOwner, string $errorKey): never
    {
        $existing = Member::query()->select(['id', 'name', 'phone'])->where('phone', $phone)->first();

        if ($existing === null) {
            throw ValidationException::withMessages([
                $errorKey => 'Pendaftaran member sedang padat. Silakan coba sekali lagi.',
            ]);
        }

        // Halaman publik memakai pesan generik agar nama pemilik nomor HP tidak bocor ke tamu.
        $message = $revealOwner
            ? "Nomor HP {$existing->phone} sudah terdaftar atas nama {$existing->name}. Gunakan nomor HP lain."
            : self::PUBLIC_DUPLICATE_PHONE_MESSAGE;

        throw ValidationException::withMessages([$errorKey => $message]);
    }
}
