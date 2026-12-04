<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Note;
use App\Models\User;

/**
 * Notas são privadas: só o leitor dono as pode ver ou alterar.
 *
 * `admin` e `developer` não têm qualquer bypass. Não existe rota de painel
 * para notas e a policy também não lhes abre a listagem.
 */
final class NotePolicy
{
    public function viewAny(User $user): bool
    {
        return $this->isReader($user);
    }

    public function view(User $user, Note $note): bool
    {
        return $this->isOwner($user, $note);
    }

    public function create(User $user): bool
    {
        return $this->isReader($user);
    }

    public function update(User $user, Note $note): bool
    {
        return $this->isOwner($user, $note);
    }

    public function delete(User $user, Note $note): bool
    {
        return $this->isOwner($user, $note);
    }

    private function isReader(User $user): bool
    {
        return $user->role === UserRole::Leitor;
    }

    private function isOwner(User $user, Note $note): bool
    {
        return $this->isReader($user) && $note->user_id === $user->id;
    }
}
