<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\MeetingMinute;
use App\Models\User;

class MeetingMinutePolicy
{
    public function viewAny(User $user): bool
    {
        return $this->isAdmin($user);
    }

    public function view(User $user, MeetingMinute $meetingMinute): bool
    {
        return $this->isAdmin($user);
    }

    public function create(User $user): bool
    {
        return $this->isAdmin($user);
    }

    public function update(User $user, MeetingMinute $meetingMinute): bool
    {
        return $this->isAdmin($user);
    }

    public function delete(User $user, MeetingMinute $meetingMinute): bool
    {
        return $this->isAdmin($user);
    }

    public function deleteAny(User $user): bool
    {
        return $this->isAdmin($user);
    }

    public function restore(User $user, MeetingMinute $meetingMinute): bool
    {
        return $this->isAdmin($user);
    }

    public function forceDelete(User $user, MeetingMinute $meetingMinute): bool
    {
        return $this->isAdmin($user);
    }

    private function isAdmin(User $user): bool
    {
        return $user->hasRole('admin');
    }
}
