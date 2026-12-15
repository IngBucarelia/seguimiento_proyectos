<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Project;
use App\Models\User;

class ProjectPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->isAdmin($user);
    }

    public function view(User $user, Project $project): bool
    {
        return $this->isAdmin($user);
    }

    public function create(User $user): bool
    {
        return $this->isAdmin($user);
    }

    public function update(User $user, Project $project): bool
    {
        return $this->isAdmin($user);
    }

    public function delete(User $user, Project $project): bool
    {
        return $this->isAdmin($user);
    }

    public function restore(User $user, Project $project): bool
    {
        return $this->isAdmin($user);
    }

    public function forceDelete(User $user, Project $project): bool
    {
        return $this->isAdmin($user);
    }

    private function isAdmin(User $user): bool
    {
        return $user->hasRole('admin');
    }
}
