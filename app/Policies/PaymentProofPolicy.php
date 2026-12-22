<?php

namespace App\Policies;

use App\Models\PaymentProof;
use App\Models\User;

final class PaymentProofPolicy
{
    public function view(User $user, PaymentProof $proof): bool
    {
        return $user->can('view', $proof->purchase);
    }
}
