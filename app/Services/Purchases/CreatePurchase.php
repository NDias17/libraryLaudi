<?php

namespace App\Services\Purchases;

use App\Enums\CouponStatus;
use App\Enums\PurchaseStatus;
use App\Exceptions\Purchases\PurchaseException;
use App\Models\Coupon;
use App\Models\Ebook;
use App\Models\Purchase;
use App\Models\User;
use App\Notifications\Purchases\PurchaseCreated;
use Illuminate\Support\Facades\DB;
use Throwable;

final class CreatePurchase
{
    /**
     * Cria uma compra nova ou devolve a compra rejeitada para re-submissão.
     *
     * Uma compra rejeitada continua a ser o mesmo registo: o leitor submete
     * um novo comprovativo e o código de referência mantém-se. Nesse caso o
     * cupão e o preço já gravados não são alterados.
     */
    public function handle(User $user, Ebook $ebook, ?int $couponId = null): Purchase
    {
        if (! $ebook->isPublished()) {
            throw PurchaseException::ebookNotPublished();
        }

        $purchase = DB::transaction(function () use ($user, $ebook, $couponId): Purchase {
            // Bloquear o Ebook serializa as criações para o mesmo livro,
            // incluindo quando ainda não existe nenhuma compra para este par.
            $lockedEbook = Ebook::query()
                ->whereKey($ebook->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $lockedEbook->isPublished()) {
                throw PurchaseException::ebookNotPublished();
            }

            $purchases = Purchase::query()
                ->where('user_id', $user->id)
                ->where('ebook_id', $lockedEbook->id)
                ->get();

            if ($purchases->contains(fn (Purchase $purchase): bool => $purchase->isApproved())) {
                throw PurchaseException::alreadyOwned();
            }

            if ($purchases->contains(fn (Purchase $purchase): bool => $purchase->isActive())) {
                throw PurchaseException::activePurchaseExists();
            }

            $rejected = $purchases
                ->sortByDesc('id')
                ->first(fn (Purchase $purchase): bool => $purchase->status === PurchaseStatus::Rejeitada);

            if ($rejected instanceof Purchase) {
                return $rejected;
            }

            // A reserva é validada e gravada dentro da mesma transacção que
            // cria a compra. O bloqueio da linha do cupão impede que duas
            // compras o reservem em simultâneo.
            $coupon = $couponId === null
                ? null
                : $this->lockEligibleCoupon($couponId, $user, $lockedEbook);

            $price = $lockedEbook->price_kz;
            $discount = $coupon?->discountFor($price) ?? 0;

            $purchase = Purchase::create([
                'user_id' => $user->id,
                'ebook_id' => $lockedEbook->id,
                'coupon_id' => $coupon?->id,
                'reference_code' => Purchase::generateReferenceCode(),
                'original_price_kz' => $price,
                'discount_kz' => $discount,
                'final_price_kz' => max(0, $price - $discount),
                'expires_at' => now()->addHours(Purchase::proofDeadlineHours()),
            ]);

            if ($coupon instanceof Coupon) {
                $coupon->forceFill([
                    'status' => CouponStatus::Reservado,
                    'purchase_id' => $purchase->id,
                    'reserved_at' => now(),
                ])->save();
            }

            return $purchase;
        }, 3);

        // Um Ebook rejeitado voltar a ser usado não gera novo email de criação.
        if ($purchase->wasRecentlyCreated) {
            // O email é acessório: falha ao enfileirar não pode invalidar a
            // compra já gravada nem devolver erro ao leitor.
            try {
                DB::afterCommit(fn () => $user->notify(new PurchaseCreated($purchase)));
            } catch (Throwable $exception) {
                report($exception);
            }
        }

        return $purchase;
    }

    private function lockEligibleCoupon(int $couponId, User $user, Ebook $ebook): Coupon
    {
        $coupon = Coupon::query()
            ->whereKey($couponId)
            ->lockForUpdate()
            ->first();

        if (! $coupon instanceof Coupon) {
            throw PurchaseException::couponNotOwned();
        }

        if ((int) $coupon->user_id !== (int) $user->id) {
            throw PurchaseException::couponNotOwned();
        }

        if ((int) $coupon->ebook_id !== (int) $ebook->id) {
            throw PurchaseException::couponWrongEbook();
        }

        if ($coupon->status !== null) {
            throw PurchaseException::couponUnavailable();
        }

        if (now()->greaterThanOrEqualTo($coupon->valid_until)) {
            throw PurchaseException::couponExpired();
        }

        if (now()->lessThan($coupon->valid_from)) {
            throw PurchaseException::couponNotYetValid();
        }

        return $coupon;
    }
}
