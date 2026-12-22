<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\ReadingProgress;
use App\Models\User;

/**
 * O progresso de leitura é privado. Só o leitor dono o vê ou actualiza;
 * `admin` e `developer` não têm bypass.
 */
final class ReadingProgressPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->isReader($user);
    }

    public function view(User $user, ReadingProgress $progress): bool
    {
        return $this->isOwner($user, $progress);
    }

    public function create(User $user): bool
    {
        return $this->isReader($user);
    }

    public function update(User $user, ReadingProgress $progress): bool
    {
        return $this->isOwner($user, $progress);
    }

    public function delete(User $user, ReadingProgress $progress): bool
    {
        return $this->isOwner($user, $progress);
    }

    private function isReader(User $user): bool
    {
        return $user->role === UserRole::Leitor;
    }

    private function isOwner(User $user, ReadingProgress $progress): bool
    {
        return $this->isReader($user) && $progress->user_id === $user->id;
    }
}
