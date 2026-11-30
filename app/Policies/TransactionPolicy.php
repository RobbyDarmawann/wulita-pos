<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\Role;
use App\Models\Member;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\Auth;

class TransactionPolicy
{
    public function viewAny(?Authenticatable $actor): bool
    {
        return $this->isActiveCashier($actor);
    }

    public function create(?Authenticatable $actor): bool
    {
        return $this->isActiveCashier($actor);
    }

    public function view(?Authenticatable $actor, Transaction $transaction): bool
    {
        // Struk hanya untuk kasir pemrosesnya; kepemilikan dari sesi, bukan parameter (K2).
        return $this->isActiveCashier($actor) && $transaction->user_id === $actor->id;
    }

    public function viewAnyForMember(?Authenticatable $actor): bool
    {
        return $this->isActiveMemberSession($actor);
    }

    public function viewForMember(?Authenticatable $actor, Transaction $transaction): bool
    {
        // Member hanya boleh membaca transaksinya sendiri berdasarkan sesi login (K2).
        return $this->isActiveMemberSession($actor) && $transaction->member_id === $actor->id;
    }

    private function isActiveMemberSession(?Authenticatable $actor): bool
    {
        return $actor instanceof Member && ! Auth::guard('web')->check();
    }

    private function isActiveCashier(?Authenticatable $actor): bool
    {
        return $actor instanceof User && $actor->is_active && $actor->role === Role::Kasir;
    }
}
