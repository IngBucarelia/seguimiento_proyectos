<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\DailyLog;
use App\Models\User;

class DailyLogPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->canUseModule($user);
    }

    public function view(User $user, DailyLog $dailyLog): bool
    {
        return $this->canAccess($user, $dailyLog);
    }

    public function create(User $user): bool
    {
        return $this->canUseModule($user);
    }

    public function update(User $user, DailyLog $dailyLog): bool
    {
        return $this->canAccess($user, $dailyLog);
    }

    public function delete(User $user, DailyLog $dailyLog): bool
    {
        return $this->canAccess($user, $dailyLog);
    }

    public function deleteAny(User $user): bool
    {
        return $this->canUseModule($user);
    }

    private function isAdmin(User $user): bool
    {
        return $user->hasRole('admin');
    }

    private function canUseModule(User $user): bool
    {
        return $user->hasAnyRole(['admin', 'colaborador']);
    }

    private function canAccess(User $user, DailyLog $dailyLog): bool
    {
        return $this->isAdmin($user)
            || ($user->hasRole('colaborador') && (int) $dailyLog->user_id === (int) $user->id);
    }
}
