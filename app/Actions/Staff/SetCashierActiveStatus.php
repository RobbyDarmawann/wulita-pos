<?php

declare(strict_types=1);

namespace App\Actions\Staff;

use App\Enums\Role;
use App\Models\Shift;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;

// Mengubah status aktif akun kasir dengan kunci baris dan menolak penonaktifan saat shift masih terbuka (K8, K9, K13).
class SetCashierActiveStatus
{
    public function execute(User $target, bool $active, User $actor): User
    {
        return DB::transaction(function () use ($target, $active, $actor): User {
            // Kunci baris akun lebih dulu agar pengecekan peran dan shift terbuka konsisten di dalam transaksi.
            $cashier = User::query()->whereKey($target->id)->lockForUpdate()->firstOrFail();

            if ($cashier->id === $actor->id || $cashier->role !== Role::Kasir) {
                throw new DomainException('Hanya akun berperan kasir yang dapat diubah statusnya.');
            }

            if (! $active && Shift::query()->openFor($cashier)->lockForUpdate()->exists()) {
                throw new DomainException(
                    "Akun kasir \"{$cashier->name}\" sedang memiliki shift terbuka. "
                    . 'Tutup shift terlebih dahulu sebelum menonaktifkan akun.',
                );
            }

            if ($cashier->is_active !== $active) {
                $cashier->forceFill(['is_active' => $active])->save();
            }

            return $cashier;
        }, 3);
    }
}
