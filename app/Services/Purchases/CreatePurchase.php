<?php

namespace App\Services\Purchases;

use App\Enums\PurchaseStatus;
use App\Exceptions\Purchases\PurchaseException;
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
     * um novo comprovativo e o código de referência mantém-se.
     */
    public function handle(User $user, Ebook $ebook): Purchase
    {
        if (! $ebook->isPublished()) {
            throw PurchaseException::ebookNotPublished();
        }

        $purchase = DB::transaction(function () use ($user, $ebook): Purchase {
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

            $price = $lockedEbook->price_kz;

            return Purchase::create([
                'user_id' => $user->id,
                'ebook_id' => $lockedEbook->id,
                'reference_code' => Purchase::generateReferenceCode(),
                'original_price_kz' => $price,
                'discount_kz' => 0,
                'final_price_kz' => $price,
            ]);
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
}
