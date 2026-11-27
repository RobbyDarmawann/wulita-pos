<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\Role;
use App\Models\Product;
use App\Models\User;

class ProductPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active && $user->role === Role::Pemilik;
    }

    public function view(User $user, Product $product): bool
    {
        return $user->is_active && $user->role === Role::Pemilik;
    }

    public function create(User $user): bool
    {
        return $user->is_active && $user->role === Role::Pemilik;
    }

    public function update(User $user, Product $product): bool
    {
        return $user->is_active && $user->role === Role::Pemilik;
    }

    public function delete(User $user, Product $product): bool
    {
        return $user->is_active && $user->role === Role::Pemilik;
    }
}
