<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\PageRead;
use App\Models\User;

/**
 * As páginas lidas são privadas e append-only. O leitor dono pode criar
 * registos e consultar um registo concreto; não há update nem delete. Uma
 * eliminação de conta remove os registos por cascata.
 *
 * Não existe `viewAny`: uma listagem de páginas não faz parte da v1 e, sem
 * ela, nenhuma rota pode expor leituras de outra pessoa.
 */
final class PageReadPolicy
{
    public function view(User $user, PageRead $pageRead): bool
    {
        return $this->isOwner($user, $pageRead);
    }

    public function create(User $user): bool
    {
        return $this->isReader($user);
    }

    private function isReader(User $user): bool
    {
        return $user->role === UserRole::Leitor;
    }

    private function isOwner(User $user, PageRead $pageRead): bool
    {
        return $this->isReader($user) && $pageRead->user_id === $user->id;
    }
}
