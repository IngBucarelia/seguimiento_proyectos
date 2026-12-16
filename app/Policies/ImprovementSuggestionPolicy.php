<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\ImprovementSuggestion;
use App\Models\User;

class ImprovementSuggestionPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->canUseModule($user);
    }

    public function view(User $user, ImprovementSuggestion $improvementSuggestion): bool
    {
        return $this->canAccess($user, $improvementSuggestion);
    }

    public function create(User $user): bool
    {
        return $this->canUseModule($user);
    }

    public function update(User $user, ImprovementSuggestion $improvementSuggestion): bool
    {
        return $this->canAccess($user, $improvementSuggestion);
    }

    public function review(User $user, ImprovementSuggestion $improvementSuggestion): bool
    {
        return $this->canAccess($user, $improvementSuggestion);
    }

    public function convertToTask(User $user, ImprovementSuggestion $improvementSuggestion): bool
    {
        return $this->canAccess($user, $improvementSuggestion);
    }

    public function convert(User $user, ImprovementSuggestion $improvementSuggestion): bool
    {
        return $this->convertToTask($user, $improvementSuggestion);
    }

    public function delete(User $user, ImprovementSuggestion $improvementSuggestion): bool
    {
        return $this->canAccess($user, $improvementSuggestion);
    }

    public function deleteAny(User $user): bool
    {
        return $this->canUseModule($user);
    }

    public function restore(User $user, ImprovementSuggestion $improvementSuggestion): bool
    {
        return $this->canAccess($user, $improvementSuggestion);
    }

    public function forceDelete(User $user, ImprovementSuggestion $improvementSuggestion): bool
    {
        return $this->canAccess($user, $improvementSuggestion);
    }

    private function isAdmin(User $user): bool
    {
        return $user->hasRole('admin');
    }

    private function canUseModule(User $user): bool
    {
        return $user->hasAnyRole(['admin', 'colaborador']);
    }

    private function canAccess(User $user, ImprovementSuggestion $improvementSuggestion): bool
    {
        return $this->isAdmin($user)
            || ($user->hasRole('colaborador')
                && (int) $improvementSuggestion->user_id === (int) $user->id);
    }
}
