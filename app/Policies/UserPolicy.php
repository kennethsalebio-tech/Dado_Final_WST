<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\User;

class UserPolicy
{
    /**
     * Determine whether the user can browse users.
     */
    public function viewAny(User $user): bool
    {
        return $user->role === UserRole::Admin;
    }

    /**
     * Determine whether the user can view another account.
     */
    public function view(User $user, User $account): bool
    {
        return $user->role === UserRole::Admin || $user->id === $account->id;
    }

    /**
     * Determine whether the user can create accounts.
     */
    public function create(User $user): bool
    {
        return $user->role === UserRole::Admin;
    }

    /**
     * Determine whether the user can update an account.
     */
    public function update(User $user, User $account): bool
    {
        return $user->role === UserRole::Admin;
    }

    /**
     * Determine whether the user can delete an account.
     */
    public function delete(User $user, User $account): bool
    {
        return $user->role === UserRole::Admin && $user->id !== $account->id;
    }
}
