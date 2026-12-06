<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Streak;
use App\Models\User;

/**
 * A sequência é privada e só o leitor dono a pode consultar. Não há
 * `update` na policy: a #106 actualiza a sequência a partir do serviço,
 * depois de validar a página, e nunca a partir de um pedido do leitor.
 *
 * Não existe `viewAny` porque a sequência é um recurso singular por leitor.
 */
final class StreakPolicy
{
    public function view(User $user, Streak $streak): bool
    {
        return $this->isOwner($user, $streak);
    }

    private function isReader(User $user): bool
    {
        return $user->role === UserRole::Leitor;
    }

    private function isOwner(User $user, Streak $streak): bool
    {
        return $this->isReader($user) && $streak->user_id === $user->id;
    }
}
