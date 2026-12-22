<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Favorite;
use App\Models\User;

/**
 * Favoritos são privados: só o leitor dono os vê ou altera. Staff não tem
 * bypass nem rota para os favoritos de outra pessoa.
 */
final class FavoritePolicy
{
    public function viewAny(User $user): bool
    {
        return $this->isReader($user);
    }

    public function view(User $user, Favorite $favorite): bool
    {
        return $this->isOwner($user, $favorite);
    }

    public function create(User $user): bool
    {
        return $this->isReader($user);
    }

    public function delete(User $user, Favorite $favorite): bool
    {
        return $this->isOwner($user, $favorite);
    }

    private function isReader(User $user): bool
    {
        return $user->role === UserRole::Leitor;
    }

    private function isOwner(User $user, Favorite $favorite): bool
    {
        return $this->isReader($user) && $favorite->user_id === $user->id;
    }
}
