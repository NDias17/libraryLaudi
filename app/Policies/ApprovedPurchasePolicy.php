<?php

namespace App\Policies;

use App\Contracts\PurchasePolicy;
use App\Models\Ebook;
use App\Models\Purchase;
use App\Models\User;

/**
 * Liberta as páginas pagas apenas quando existe uma compra aprovada.
 */
final class ApprovedPurchasePolicy implements PurchasePolicy
{
    public function hasApprovedPurchase(User $user, Ebook $ebook): bool
    {
        return Purchase::query()
            ->where('user_id', $user->id)
            ->where('ebook_id', $ebook->id)
            ->approved()
            ->exists();
    }
}
