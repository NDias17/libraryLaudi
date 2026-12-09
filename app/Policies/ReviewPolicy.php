<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Review;
use App\Models\User;

final class ReviewPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->role->canAccessPanel();
    }

    public function view(User $user, Review $review): bool
    {
        return $this->isOwner($user, $review) || $user->role->canAccessPanel();
    }

    public function create(User $user): bool
    {
        return $user->role === UserRole::Leitor;
    }

    public function update(User $user, Review $review): bool
    {
        return $this->isOwner($user, $review);
    }

    public function delete(User $user, Review $review): bool
    {
        return $this->isOwner($user, $review);
    }

    public function hide(User $user, Review $review): bool
    {
        return $user->isAdmin() && $review->isVisible();
    }

    public function restore(User $user, Review $review): bool
    {
        return $user->isAdmin() && ! $review->isVisible();
    }

    private function isOwner(User $user, Review $review): bool
    {
        return $user->role === UserRole::Leitor && $review->user_id === $user->id;
    }
}
