<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\User;
use App\Models\UserMedal;

/**
 * As medalhas ganhas são privadas e permanentes: o leitor só as consulta,
 * nunca as cria, altera ou remove. `admin` e `developer` não têm bypass.
 */
final class UserMedalPolicy
{
    /**
     * Autoriza a colecção do próprio leitor. Qualquer listagem tem de partir
     * de `$user->userMedals()` ou `$user->medals()`; nunca de
     * `UserMedal::query()` sem filtro por `auth()->id()`.
     */
    public function viewAny(User $user): bool
    {
        return $this->isReader($user);
    }

    public function view(User $user, UserMedal $userMedal): bool
    {
        return $this->isOwner($user, $userMedal);
    }

    private function isReader(User $user): bool
    {
        return $user->role === UserRole::Leitor;
    }

    private function isOwner(User $user, UserMedal $userMedal): bool
    {
        return $this->isReader($user) && $userMedal->user_id === $user->id;
    }
}
