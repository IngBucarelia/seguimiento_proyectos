<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\DeliveryAct;
use App\Models\User;

class DeliveryActPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->canUseModule($user);
    }

    public function view(User $user, DeliveryAct $deliveryAct): bool
    {
        return $this->canAccess($user, $deliveryAct);
    }

    public function create(User $user): bool
    {
        return $this->canUseModule($user);
    }

    public function update(User $user, DeliveryAct $deliveryAct): bool
    {
        return $this->canAccess($user, $deliveryAct);
    }

    public function delete(User $user, DeliveryAct $deliveryAct): bool
    {
        return $this->canAccess($user, $deliveryAct);
    }

    public function deleteAny(User $user): bool
    {
        return $this->canUseModule($user);
    }

    public function restore(User $user, DeliveryAct $deliveryAct): bool
    {
        return $this->canAccess($user, $deliveryAct);
    }

    public function forceDelete(User $user, DeliveryAct $deliveryAct): bool
    {
        return $this->canAccess($user, $deliveryAct);
    }

    private function isAdmin(User $user): bool
    {
        return $user->hasRole('admin');
    }

    private function canUseModule(User $user): bool
    {
        return $user->hasAnyRole(['admin', 'colaborador']);
    }

    private function canAccess(User $user, DeliveryAct $deliveryAct): bool
    {
        return $this->isAdmin($user)
            || ($user->hasRole('colaborador') && (int) $deliveryAct->created_by === (int) $user->id);
    }
}
