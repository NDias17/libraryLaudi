<?php

namespace App\Contracts;

use App\Models\Ebook;
use App\Models\User;

/**
 * Regra de acesso às páginas pagas de um Ebook.
 *
 * A ligação às compras reais entra no M3; até lá existe uma implementação
 * provisória que não liberta nenhuma página paga.
 */
interface PurchasePolicy
{
    public function hasApprovedPurchase(User $user, Ebook $ebook): bool;
}
