<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Contracts\Auth\Authenticatable;

class UserPolicy
{
    public function viewAny(?Authenticatable $actor): bool
    {
        return $this->isActiveOwner($actor);
    }

    public function create(?Authenticatable $actor): bool
    {
        return $this->isActiveOwner($actor);
    }

    public function toggleActive(?Authenticatable $actor, User $target): bool
    {
        // Pemilik tidak pernah boleh menonaktifkan dirinya sendiri ataupun akun pemilik lain.
        return $this->isActiveOwner($actor)
            && $actor instanceof User
            && $actor->id !== $target->id
            && $target->role === Role::Kasir;
    }

    private function isActiveOwner(?Authenticatable $actor): bool
    {
        return $actor instanceof User && $actor->is_active && $actor->role === Role::Pemilik;
    }
}
