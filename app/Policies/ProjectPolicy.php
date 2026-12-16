<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Project;
use App\Models\User;

class ProjectPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->canUseModule($user);
    }

    public function view(User $user, Project $project): bool
    {
        return $this->canAccess($user, $project);
    }

    public function create(User $user): bool
    {
        return $this->canUseModule($user);
    }

    public function update(User $user, Project $project): bool
    {
        return $this->canAccess($user, $project);
    }

    public function delete(User $user, Project $project): bool
    {
        return $this->canAccess($user, $project);
    }

    public function restore(User $user, Project $project): bool
    {
        return $this->canAccess($user, $project);
    }

    public function forceDelete(User $user, Project $project): bool
    {
        return $this->canAccess($user, $project);
    }

    private function isAdmin(User $user): bool
    {
        return $user->hasRole('admin');
    }

    private function canUseModule(User $user): bool
    {
        return $user->hasAnyRole(['admin', 'colaborador']);
    }

    private function canAccess(User $user, Project $project): bool
    {
        return $this->isAdmin($user)
            || ($user->hasRole('colaborador') && (int) $project->created_by === (int) $user->id);
    }
}
