<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\SoftwareRequirementSpec;
use App\Models\User;

class SoftwareRequirementSpecPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->canUseModule($user);
    }

    public function view(User $user, SoftwareRequirementSpec $softwareRequirementSpec): bool
    {
        return $this->canAccess($user, $softwareRequirementSpec);
    }

    public function create(User $user): bool
    {
        return $this->canUseModule($user);
    }

    public function update(User $user, SoftwareRequirementSpec $softwareRequirementSpec): bool
    {
        return $this->canAccess($user, $softwareRequirementSpec);
    }

    public function delete(User $user, SoftwareRequirementSpec $softwareRequirementSpec): bool
    {
        return $this->canAccess($user, $softwareRequirementSpec);
    }

    public function deleteAny(User $user): bool
    {
        return $this->canUseModule($user);
    }

    public function duplicate(User $user, SoftwareRequirementSpec $softwareRequirementSpec): bool
    {
        return $this->canAccess($user, $softwareRequirementSpec);
    }

    public function restore(User $user, SoftwareRequirementSpec $softwareRequirementSpec): bool
    {
        return $this->canAccess($user, $softwareRequirementSpec);
    }

    public function forceDelete(User $user, SoftwareRequirementSpec $softwareRequirementSpec): bool
    {
        return $this->canAccess($user, $softwareRequirementSpec);
    }

    private function isAdmin(User $user): bool
    {
        return $user->hasRole('admin');
    }

    private function canUseModule(User $user): bool
    {
        return $user->hasAnyRole(['admin', 'colaborador']);
    }

    private function canAccess(User $user, SoftwareRequirementSpec $softwareRequirementSpec): bool
    {
        return $this->isAdmin($user)
            || ($user->hasRole('colaborador')
                && (int) $softwareRequirementSpec->created_by === (int) $user->id);
    }
}
