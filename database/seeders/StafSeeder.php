<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

class StafSeeder extends Seeder
{
    /**
     * Akun staf awal: pemilik & kasir1, aman dijalankan berulang (idempoten).
     */
    public function run(): void
    {
        // Kata sandi demo "password" KHUSUS LOKAL; wajib diganti sebelum sistem dipakai sungguhan (K7).
        if (! app()->isLocal()) {
            throw new RuntimeException('StafSeeder hanya boleh dijalankan di lingkungan lokal (APP_ENV=local).');
        }

        $this->upsertStaff('pemilik', 'Pemilik Wulita', Role::Pemilik);
        $this->upsertStaff('kasir1', 'Kasir 1', Role::Kasir);
    }

    private function upsertStaff(string $username, string $name, Role $role): void
    {
        // forceFill karena role & is_active sengaja di luar $fillable (K5).
        User::query()->firstOrNew(['username' => $username])->forceFill([
            'name' => $name,
            'email' => $username . '@wulita.test',
            'password' => 'password',
            'role' => $role,
            'is_active' => true,
        ])->save();
    }
}
