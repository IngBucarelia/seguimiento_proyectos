<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    /**
     * Determine whether the user can view the users and roles module.
     */
    public function viewAny(User $user): bool
    {
        return $this->isAdmin($user);
    }

    /**
     * Determine whether the user can view the given user.
     */
    public function view(User $user, User $model): bool
    {
        return $this->isAdmin($user);
    }

    /**
     * Determine whether the user can create users.
     */
    public function create(User $user): bool
    {
        return $this->isAdmin($user);
    }

    /**
     * Determine whether the user can update the given user.
     */
    public function update(User $user, User $model): bool
    {
        return $this->isAdmin($user);
    }

    /**
     * Determine whether the user can deactivate the given user.
     *
     * An administrator can never deactivate their own account.
     */
    public function deactivate(User $user, User $model): bool
    {
        return $this->isAdmin($user)
            && (int) $user->id !== (int) $model->id
            && $model->is_active;
    }

    /**
     * Determine whether the user can reactivate the given user.
     */
    public function reactivate(User $user, User $model): bool
    {
        return $this->isAdmin($user) && ! $model->is_active;
    }

    /**
     * Users are never deleted to preserve historical traceability.
     */
    public function delete(User $user, User $model): bool
    {
        return false;
    }

    /**
     * Users are never deleted to preserve historical traceability.
     */
    public function deleteAny(User $user): bool
    {
        return false;
    }

    /**
     * Users are never deleted to preserve historical traceability.
     */
    public function restore(User $user, User $model): bool
    {
        return false;
    }

    /**
     * Users are never deleted to preserve historical traceability.
     */
    public function forceDelete(User $user, User $model): bool
    {
        return false;
    }

    private function isAdmin(User $user): bool
    {
        return $user->hasRole('admin');
    }
}
