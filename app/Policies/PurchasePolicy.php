<?php

namespace App\Policies;

use App\Models\Purchase;
use App\Models\User;

final class PurchasePolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Purchase $purchase): bool
    {
        return $purchase->user_id === $user->id || $this->isStaff($user);
    }

    public function review(User $user, Purchase $purchase): bool
    {
        return $this->isStaff($user);
    }

    public function submitProof(User $user, Purchase $purchase): bool
    {
        return $purchase->user_id === $user->id
            && $purchase->status->canSubmitProof();
    }

    public function cancel(User $user, Purchase $purchase): bool
    {
        return $purchase->user_id === $user->id
            && $purchase->status->canBeCancelled();
    }

    private function isStaff(User $user): bool
    {
        return $user->role->canAccessPanel();
    }
}
