<?php

namespace App\Contracts;

use App\Models\Purchase;

/**
 * Avisa a equipa de que uma compra tem um comprovativo novo.
 *
 * O domínio não depende do Filament: a implementação concreta vive no painel.
 */
interface PurchaseReviewNotifier
{
    public function notify(Purchase $purchase): void;
}
