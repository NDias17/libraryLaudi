<?php

namespace App\Contracts;

use App\Models\Ebook;
use App\Models\User;

/**
 * Regra de acesso às páginas pagas de um Ebook.
 *
 * A implementação consulta as compras aprovadas do leitor. A degustação
 * continua a ser decidida pelo total de páginas de pré-visualização.
 */
interface PurchasePolicy
{
    public function hasApprovedPurchase(User $user, Ebook $ebook): bool;
}
