<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\MeetingMinute;
use App\Models\User;

class MeetingMinutePolicy
{
    public function viewAny(User $user): bool
    {
        return $this->canUseModule($user);
    }

    public function view(User $user, MeetingMinute $meetingMinute): bool
    {
        return $this->canAccess($user, $meetingMinute);
    }

    public function create(User $user): bool
    {
        return $this->canUseModule($user);
    }

    public function update(User $user, MeetingMinute $meetingMinute): bool
    {
        return $this->canAccess($user, $meetingMinute);
    }

    public function delete(User $user, MeetingMinute $meetingMinute): bool
    {
        return $this->canAccess($user, $meetingMinute);
    }

    public function deleteAny(User $user): bool
    {
        return $this->canUseModule($user);
    }

    public function restore(User $user, MeetingMinute $meetingMinute): bool
    {
        return $this->canAccess($user, $meetingMinute);
    }

    public function forceDelete(User $user, MeetingMinute $meetingMinute): bool
    {
        return $this->canAccess($user, $meetingMinute);
    }

    private function isAdmin(User $user): bool
    {
        return $user->hasRole('admin');
    }

    private function canUseModule(User $user): bool
    {
        return $user->hasAnyRole(['admin', 'colaborador']);
    }

    private function canAccess(User $user, MeetingMinute $meetingMinute): bool
    {
        return $this->isAdmin($user)
            || ($user->hasRole('colaborador') && (int) $meetingMinute->created_by === (int) $user->id);
    }
}
