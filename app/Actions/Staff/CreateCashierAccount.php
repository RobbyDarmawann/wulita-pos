<?php

declare(strict_types=1);

namespace App\Actions\Staff;

use App\Enums\Role;
use App\Models\User;
use DomainException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

// Membuat akun staf berperan terkunci kasir secara atomik dengan penanganan benturan username unik (K5, K8, K13).
class CreateCashierAccount
{
    /**
     * @param  array{name: string, username: string, password: string}  $validated
     */
    public function execute(array $validated): User
    {
        $name = trim($validated['name']);
        $username = strtolower(trim($validated['username']));

        try {
            return DB::transaction(function () use ($name, $username, $validated): User {
                // Kunci pemeriksaan username agar dua permintaan serentak tidak membuat akun ganda.
                if (User::query()->where('username', $username)->lockForUpdate()->exists()) {
                    throw new DomainException('Username sudah dipakai oleh akun staf lain.');
                }

                return $this->storeCashier($name, $username, $validated['password']);
            }, 3);
        } catch (UniqueConstraintViolationException) {
            throw new DomainException('Username sudah dipakai oleh akun staf lain.');
        }
    }

    private function storeCashier(string $name, string $username, string $password): User
    {
        $user = new User([
            'name' => $name,
            'username' => $username,
            'email' => $this->resolveInternalEmail($username),
            'password' => $password,
        ]);

        // Peran & status aktif dikunci dari server di luar $fillable agar tidak bisa dimanipulasi klien (K5).
        $user->forceFill([
            'role' => Role::Kasir,
            'is_active' => true,
        ])->save();

        return $user;
    }

    private function resolveInternalEmail(string $username): string
    {
        $candidate = $username . '@wulita.test';

        if (! User::query()->where('email', $candidate)->exists()) {
            return $candidate;
        }

        return $username . '.' . Str::lower(Str::random(6)) . '@wulita.test';
    }
}
