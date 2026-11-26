<?php

namespace App\Policies;

use App\Contracts\PurchasePolicy;
use App\Models\Ebook;
use App\Models\User;

/**
 * Implementação provisória usada até às compras do M3.
 *
 * A degustação continua a funcionar: esta policy só decide o acesso às
 * páginas além de `preview_pages`.
 */
final class PendingPurchasePolicy implements PurchasePolicy
{
    public function hasApprovedPurchase(User $user, Ebook $ebook): bool
    {
        return false;
    }
}
