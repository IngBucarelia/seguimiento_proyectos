<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Task;
use App\Models\User;

class TaskPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->canUseModule($user);
    }

    public function view(User $user, Task $task): bool
    {
        return $this->canAccess($user, $task);
    }

    public function create(User $user): bool
    {
        return $this->canUseModule($user);
    }

    public function update(User $user, Task $task): bool
    {
        return $this->canAccess($user, $task);
    }

    public function delete(User $user, Task $task): bool
    {
        return $this->canAccess($user, $task);
    }

    public function deleteAny(User $user): bool
    {
        return $this->canUseModule($user);
    }

    public function restore(User $user, Task $task): bool
    {
        return $this->canAccess($user, $task);
    }

    public function forceDelete(User $user, Task $task): bool
    {
        return $this->canAccess($user, $task);
    }

    private function isAdmin(User $user): bool
    {
        return $user->hasRole('admin');
    }

    private function canUseModule(User $user): bool
    {
        return $user->hasAnyRole(['admin', 'colaborador']);
    }

    private function canAccess(User $user, Task $task): bool
    {
        return $this->isAdmin($user)
            || ($user->hasRole('colaborador') && (int) $task->created_by === (int) $user->id);
    }
}
