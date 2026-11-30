<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\Role;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Contracts\Auth\Authenticatable;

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

    private function isActiveCashier(?Authenticatable $actor): bool
    {
        return $actor instanceof User && $actor->is_active && $actor->role === Role::Kasir;
    }
}
