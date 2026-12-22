<?php

namespace App\Services\Reviews;

use App\Enums\UserRole;
use App\Models\Ebook;
use App\Models\PageRead;
use App\Models\Purchase;
use App\Models\User;

final class ReviewEligibility
{
    public function isEligible(User $user, Ebook $ebook): bool
    {
        return $user->role === UserRole::Leitor
            && ($this->hasApprovedPurchase($user, $ebook) || $this->hasAcceptedPageRead($user, $ebook));
    }

    public function hasApprovedPurchase(User $user, Ebook $ebook): bool
    {
        return Purchase::query()
            ->where('user_id', $user->id)
            ->where('ebook_id', $ebook->id)
            ->approved()
            ->exists();
    }

    public function hasAcceptedPageRead(User $user, Ebook $ebook): bool
    {
        // Um PageRead só é gravado depois de o servidor aceitar o sinal de
        // leitura; a existência do registo é a prova de elegibilidade.
        return PageRead::query()
            ->where('user_id', $user->id)
            ->where('ebook_id', $ebook->id)
            ->exists();
    }
}
