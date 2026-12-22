<?php

namespace App\Console\Commands;

use App\Enums\PurchaseStatus;
use App\Models\Purchase;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;

final class ExpirePurchases extends Command
{
    /**
     * @var string
     */
    protected $signature = 'purchases:expire';

    /**
     * @var string
     */
    protected $description = 'Cancela compras que aguardam comprovativo além do prazo e liberta os cupões.';

    public function handle(): int
    {
        $hours = Purchase::proofDeadlineHours();
        $cutoff = now()->subHours($hours);
        $expired = 0;

        Purchase::query()
            ->where('status', PurchaseStatus::AguardaComprovativo)
            ->where(function (Builder $query) use ($cutoff): void {
                $query
                    ->where(function (Builder $query): void {
                        $query->whereNotNull('expires_at')
                            ->where('expires_at', '<=', now());
                    })
                    ->orWhere(function (Builder $query) use ($cutoff): void {
                        // Compras anteriores à coluna `expires_at` usam a data
                        // de criação como prazo de compatibilidade.
                        $query->whereNull('expires_at')
                            ->where('created_at', '<=', $cutoff);
                    });
            })
            ->select('id')
            ->chunkById(100, function ($purchases) use (&$expired): void {
                foreach ($purchases as $purchase) {
                    if ($purchase->expire()) {
                        $expired++;
                    }
                }
            });

        $this->info(sprintf('%d compra(s) cancelada(s) por falta de comprovativo.', $expired));

        return self::SUCCESS;
    }
}
