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
 */
#[Fillable([
    'slug',
    'title',
    'description',
    'cover_path',
    'price_kz',
    'page_count',
    'preview_pages',
    'status',
    'published_at',
    'original_path',
])]
class Ebook extends Model
{
    /** @use HasFactory<EbookFactory> */
    use HasFactory;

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

    /**
     * @param  Builder<Ebook>  $query
     */
    public function scopePublished(Builder $query): void
    {
        $query->where('status', EbookStatus::Publicado);
    }
}
