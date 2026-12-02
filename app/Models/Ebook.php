<?php

namespace App\Models;

use App\Enums\EbookStatus;
use Database\Factories\EbookFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property EbookStatus $status
 * @property string|null $processing_error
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
        ];
    }

    /**
     * @return HasMany<EbookPage, $this>
     */
    public function pages(): HasMany
    {
        return $this->hasMany(EbookPage::class)->orderBy('number');
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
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
        $this->forceFill([
            'status' => EbookStatus::Publicado,
            'published_at' => now(),
        ])->save();
    }

    /**
     * Regista um novo original e deixa o Ebook pronto para reprocessamento.
     *
     * As páginas antigas só são removidas pelo job, depois de o novo conjunto
     * estar gravado; por isso este método não mexe nas páginas nem apaga
     * ficheiros.
     */
    public function setOriginalPath(string $path): void
    {
        $this->forceFill([
            'original_path' => $path,
            'page_count' => 0,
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
