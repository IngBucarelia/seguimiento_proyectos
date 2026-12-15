<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\ImprovementSuggestion;
use App\Models\User;

class ImprovementSuggestionPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->isAdmin($user) || $this->canSubmitImprovements($user);
    }

    public function view(User $user, ImprovementSuggestion $improvementSuggestion): bool
    {
        return $this->isAdmin($user)
            || ($this->canSubmitImprovements($user) && $this->isOwnSuggestion($user, $improvementSuggestion));
    }

    public function create(User $user): bool
    {
        return $this->isAdmin($user) || $this->canSubmitImprovements($user);
    }

    public function update(User $user, ImprovementSuggestion $improvementSuggestion): bool
    {
        if ($this->isAdmin($user)) {
            return true;
        }

        return $this->canSubmitImprovements($user)
            && $this->isOwnSuggestion($user, $improvementSuggestion)
            && in_array($improvementSuggestion->status, [
                ImprovementSuggestion::STATUS_PENDING,
                ImprovementSuggestion::STATUS_UNDER_REVIEW,
            ], true);
    }

    public function review(User $user, ImprovementSuggestion $improvementSuggestion): bool
    {
        return $this->isAdmin($user);
    }

    public function convertToTask(User $user, ImprovementSuggestion $improvementSuggestion): bool
    {
        return $this->isAdmin($user);
    }

    public function convert(User $user, ImprovementSuggestion $improvementSuggestion): bool
    {
        return $this->convertToTask($user, $improvementSuggestion);
    }

    public function delete(User $user, ImprovementSuggestion $improvementSuggestion): bool
    {
        return $this->isAdmin($user);
    }

    public function deleteAny(User $user): bool
    {
        return $this->isAdmin($user);
    }

    public function restore(User $user, ImprovementSuggestion $improvementSuggestion): bool
    {
        return $this->isAdmin($user);
    }

    public function forceDelete(User $user, ImprovementSuggestion $improvementSuggestion): bool
    {
        return $this->isAdmin($user);
    }

    private function isAdmin(User $user): bool
    {
        return $user->hasRole('admin');
    }

    /**
     * Future collaborator flow gate: requires both the role and the reserved permission.
     */
    private function canSubmitImprovements(User $user): bool
    {
        return $user->hasRole('colaborador')
            && $user->checkPermissionTo('submit_improvement_suggestions');
    }

    private function isOwnSuggestion(User $user, ImprovementSuggestion $improvementSuggestion): bool
    {
        return (int) $improvementSuggestion->user_id === (int) $user->id;
    }
}
