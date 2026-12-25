<?php

namespace App\Models;

use App\Enums\EbookStatus;
use App\Enums\LegacyPublicationStatus;
use App\Jobs\IssueCouponsForEbook;
use App\Services\Coupons\CouponIssuer;
use Database\Factories\EbookFactory;
use DomainException;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property EbookStatus $status
 * @property string|null $processing_error
 * @property Carbon|null $first_published_at
 * @property Carbon|null $coupons_issued_at
 * @property array<string, mixed>|null $coupon_snapshot
 * @property LegacyPublicationStatus $legacy_publication_status
 */
#[Fillable([
    'slug',
    'title',
    'description',
    'cover_path',
    'price_kz',
    'page_count',
    'preview_pages',
])]
class Ebook extends Model
{
    /** @use HasFactory<EbookFactory> */
    use HasFactory;

    /**
     * A capa aparece na landing, por isso vive no disco público.
     */
    public const COVER_DISK = 'public';

    /**
     * O PDF original e as páginas vivem sempre no disco privado.
     */
    public const CONTENT_DISK = 'ebooks';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'price_kz' => 'integer',
            'page_count' => 'integer',
            'preview_pages' => 'integer',
            'status' => EbookStatus::class,
            'published_at' => 'datetime',
            'first_published_at' => 'datetime',
            'coupons_issued_at' => 'datetime',
            'coupon_snapshot' => 'array',
            'legacy_publication_status' => LegacyPublicationStatus::class,
        ];
    }

    /**
     * @return HasMany<EbookPage, $this>
     */
    public function pages(): HasMany
    {
        return $this->hasMany(EbookPage::class)->orderBy('number');
    }

    /**
     * @return HasMany<Review, $this>
     */
    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    /**
     * @return HasMany<Coupon, $this>
     */
    public function coupons(): HasMany
    {
        return $this->hasMany(Coupon::class);
    }

    /**
     * @return HasMany<Purchase, $this>
     */
    public function purchases(): HasMany
    {
        return $this->hasMany(Purchase::class);
    }

    /**
     * @return HasMany<Note, $this>
     */
    public function notes(): HasMany
    {
        return $this->hasMany(Note::class);
    }

    /**
     * @return HasMany<Favorite, $this>
     */
    public function favorites(): HasMany
    {
        return $this->hasMany(Favorite::class);
    }

    /**
     * @return HasMany<ReadingProgress, $this>
     */
    public function readingProgresses(): HasMany
    {
        return $this->hasMany(ReadingProgress::class);
    }

    /**
     * @return HasMany<PageRead, $this>
     */
    public function pageReads(): HasMany
    {
        return $this->hasMany(PageRead::class);
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /**
     * Total de páginas que o leitor consegue realmente abrir.
     *
     * `page_count` pode ficar temporariamente acima das páginas processadas;
     * nesse caso o leitor e o progresso usam o maior número existente.
     */
    public function effectivePageCount(): int
    {
        if ($this->relationLoaded('pages')) {
            $available = (int) ($this->pages->max('number') ?? 0);
        } elseif (array_key_exists('pages_max_number', $this->attributes)) {
            // Carregado via `withMax('pages as pages_max_number', 'number')`
            // nas listagens para evitar uma consulta por cartão.
            $available = (int) ($this->attributes['pages_max_number'] ?? 0);
        } else {
            $available = (int) ($this->pages()->max('number') ?? 0);
        }

        return $available > 0 ? $available : $this->page_count;
    }

    public function isPublished(): bool
    {
        return $this->status->isPublished();
    }

    public function markAsProcessing(): void
    {
        $this->forceFill([
            'status' => EbookStatus::AProcessar,
            'processing_error' => null,
        ])->save();
    }

    /**
     * Um Ebook já publicado continua visível enquanto as páginas são
     * substituídas; nesse caso mantém-se `publicado` em vez de voltar a
     * `rascunho`.
     */
    public function markAsReady(int $pageCount, bool $keepPublished = false): void
    {
        $this->forceFill([
            'status' => $keepPublished ? EbookStatus::Publicado : EbookStatus::Rascunho,
            'page_count' => $pageCount,
            'processing_error' => null,
        ])->save();
    }

    public function markAsFailed(string $message, ?EbookStatus $status = null): void
    {
        $this->forceFill([
            'status' => $status ?? EbookStatus::Falhou,
            'processing_error' => mb_substr($message, 0, 2000),
        ])->save();
    }

    public function publish(): void
    {
        if ($this->legacy_publication_status === LegacyPublicationStatus::Unclassified) {
            throw new DomainException('Classifica este Ebook para cupões antes de publicar.');
        }

        $publishedAt = now();
        $firstPublishedAt = $this->first_published_at;

        // Num Ebook legado já publicado antes da M6 a data histórica é
        // desconhecida. A republicação não pode inventá-la com a data actual.
        if (
            $firstPublishedAt === null
            && $this->legacy_publication_status !== LegacyPublicationStatus::PreviouslyPublished
        ) {
            $firstPublishedAt = $publishedAt;
        }

        $this->forceFill([
            'status' => EbookStatus::Publicado,
            'published_at' => $publishedAt,
            'first_published_at' => $firstPublishedAt,
        ])->save();

        if (
            $this->coupons_issued_at === null
            && $this->legacy_publication_status !== LegacyPublicationStatus::PreviouslyPublished
        ) {
            app(CouponIssuer::class)->capture($this);
            IssueCouponsForEbook::dispatch($this);
        }
    }

    public function unpublish(): void
    {
        $this->forceFill([
            'status' => EbookStatus::Rascunho,
            'published_at' => null,
        ])->save();
    }

    /**
     * Um Ebook só pode ser publicado quando tem páginas processadas e a
     * degustação não ultrapassa o total de páginas.
     */
    public function canBePublished(): bool
    {
        return $this->publicationBlockers() === [];
    }

    public function publicationStatusMessage(): string
    {
        if ($this->isPublished()) {
            return filled($this->processing_error)
                ? 'Publicado. O último reprocessamento falhou; as páginas anteriores continuam disponíveis. Reprocessa o PDF para tentar novamente.'
                : 'Publicado. Próximo passo: usa «Despublicar» se precisares de o retirar do catálogo.';
        }

        if ($this->status === EbookStatus::Falhou) {
            $hasPages = $this->pages()->exists();

            return $hasPages
                ? 'O último processamento falhou. As páginas anteriores continuam guardadas, mas este Ebook não pode ser publicado até o PDF ser reprocessado com sucesso.'
                : 'O processamento do PDF falhou. Corrige o erro indicado e reprocessa o ficheiro antes de publicar.';
        }

        $blockers = $this->publicationBlockers();

        return $blockers === []
            ? 'Pronto para publicar. Usa a acção «Publicar» no topo desta página.'
            : implode(' ', $blockers);
    }

    /** @return list<string> */
    public function publicationBlockers(): array
    {
        $blockers = [];

        if ($this->legacy_publication_status === LegacyPublicationStatus::Unclassified) {
            $blockers[] = 'Classifica este Ebook para cupões antes de publicar.';
        }

        if ($this->status === EbookStatus::AProcessar) {
            $blockers[] = 'O PDF ainda está a ser processado.';
        } elseif ($this->status === EbookStatus::Falhou) {
            $blockers[] = 'O processamento do PDF falhou; reprocessa o ficheiro antes de publicar.';
        } elseif ($this->page_count < 1) {
            $blockers[] = 'Carrega e processa um PDF com pelo menos uma página.';
        } else {
            $processedPages = $this->pages()->count();
            if ($processedPages !== $this->page_count) {
                $blockers[] = "As páginas processadas não correspondem ao total indicado ({$processedPages}/{$this->page_count}).";
            }

            if ($this->preview_pages > $this->page_count) {
                $blockers[] = "A degustação tem {$this->preview_pages} páginas, mas o Ebook tem {$this->page_count}; reduz a degustação.";
            }
        }

        return $blockers;
    }

    /**
     * Regista um novo original e limpa o erro anterior.
     *
     * `page_count` e as páginas antigas só mudam quando o job termina com
     * sucesso: se falhar, o Ebook continua a servir o conjunto anterior.
     */
    public function setOriginalPath(string $path): void
    {
        $this->forceFill([
            'original_path' => $path,
            'processing_error' => null,
        ])->save();
    }

    /**
     * @param  Builder<Ebook>  $query
     */
    public function scopePublished(Builder $query): void
    {
        $query->where('status', EbookStatus::Publicado);
    }
}
