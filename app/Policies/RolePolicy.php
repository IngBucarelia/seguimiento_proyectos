<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;
use Spatie\Permission\Models\Role;

class RolePolicy
{
    /**
     * Determine whether the user can view the roles and permissions module.
     */
    public function viewAny(User $user): bool
    {
        return $this->isAdmin($user);
    }

    /**
     * Determine whether the user can view the given role.
     */
    public function view(User $user, Role $role): bool
    {
        return $this->isAdmin($user);
    }

    /**
     * Determine whether the user can create roles.
     */
    public function create(User $user): bool
    {
        return $this->isAdmin($user);
    }

    /**
     * Determine whether the user can update the given role.
     */
    public function update(User $user, Role $role): bool
    {
        return $this->isAdmin($user);
    }

    /**
     * Roles are never deleted; the admin role is protected by design.
     */
    public function delete(User $user, Role $role): bool
    {
        return false;
    }

    /**
     * Roles are never deleted; the admin role is protected by design.
     */
    public function deleteAny(User $user): bool
    {
        return false;
    }

    private function isAdmin(User $user): bool
    {
        return $user->hasRole('admin');
    }
}
