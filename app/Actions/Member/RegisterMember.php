<?php

declare(strict_types=1);

namespace App\Actions\Member;

use App\Enums\Level;
use App\Models\Member;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

// Memusatkan pembuatan member baru dan kode unik WLT-XXXXXX agar dipakai seragam oleh pemilik dan kasir.
class RegisterMember
{
    private const ALPHABET = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ';

    private const CODE_LENGTH = 6;

    /**
     * @param  array{name: string, phone: string, password: string}  $validated
     */
    public function execute(array $validated): Member
    {
        try {
            return DB::transaction(fn (): Member => $this->persistMember($validated));
        } catch (UniqueConstraintViolationException) {
            $this->throwDuplicateError($validated['phone']);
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

    private function throwDuplicateError(string $phone): never
    {
        $existing = Member::query()->select(['id', 'name', 'phone'])->where('phone', $phone)->first();

        if ($existing !== null) {
            throw ValidationException::withMessages([
                'form.phone' => "Nomor HP {$existing->phone} sudah terdaftar atas nama {$existing->name}. "
                    . 'Gunakan nomor HP lain.',
            ]);
        }

        throw ValidationException::withMessages([
            'form.phone' => 'Pendaftaran member sedang padat. Silakan tekan Simpan sekali lagi.',
        ]);
    }
}
