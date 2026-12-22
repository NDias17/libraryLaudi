<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Models\Ebook;
use App\Services\Coupons\CouponIssuer;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/**
 * Emite cupões depois da primeira publicação efectiva de um Ebook.
 *
 * A publicação não depende do resultado deste job; se a fila falhar, o Ebook
 * continua publicado e o cupão pode ser reprocessado sem duplicar emissões.
 */
final class IssueCouponsForEbook implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use SerializesModels;

    public function __construct(public readonly Ebook $ebook) {}

    public function handle(CouponIssuer $issuer): void
    {
        $issuer->issueFor($this->ebook);
    }
}
