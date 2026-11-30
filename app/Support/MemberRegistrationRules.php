<?php

declare(strict_types=1);

namespace App\Support;

// Satu sumber aturan validasi dasar pendaftaran member agar sisi staf dan mandiri tetap identik (K3).
class MemberRegistrationRules
{
    /**
     * @return array<string, array<int, string>>
     */
    public static function baseRules(bool $confirmedPassword = false): array
    {
        $passwordRules = ['required', 'string', 'min:6', 'max:255'];

        if ($confirmedPassword) {
            $passwordRules[] = 'confirmed';
        }

        return [
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['bail', 'required', 'string', 'regex:/^[0-9]+$/', 'min:9', 'max:20'],
            'password' => $passwordRules,
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function baseMessages(string $passwordLabel = 'Kata sandi'): array
    {
        return [
            'name.required' => 'Nama member wajib diisi.',
            'name.max' => 'Nama member paling banyak 100 karakter.',
            'phone.required' => 'Nomor HP wajib diisi.',
            'phone.regex' => 'Nomor HP hanya boleh berisi angka tanpa spasi atau tanda hubung.',
            'phone.min' => 'Nomor HP minimal 9 angka.',
            'phone.max' => 'Nomor HP paling banyak 20 angka.',
            'password.required' => "{$passwordLabel} wajib diisi.",
            'password.min' => "{$passwordLabel} minimal 6 karakter.",
            'password.max' => "{$passwordLabel} paling banyak 255 karakter.",
            'password.confirmed' => 'Konfirmasi kata sandi tidak sama.',
        ];
    }
}
