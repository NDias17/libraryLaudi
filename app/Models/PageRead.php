<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\PageReadFactory;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $page
 * @property Carbon $day
 */
#[Fillable([
    'user_id',
    'ebook_id',
    'page',
    'day',
])]
class PageRead extends Model
{
    /** @use HasFactory<PageReadFactory> */
    use HasFactory;

    /**
     * O dia de leitura é sempre o de Luanda, independentemente do fuso do
     * servidor ou do dispositivo.
     */
    public const TIMEZONE = 'Africa/Luanda';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'page' => 'integer',
            'day' => 'date',
        ];
    }

    /**
     * Converte um instante para o dia civil de Luanda.
     */
    public static function dayFor(DateTimeInterface $moment): CarbonImmutable
    {
        return CarbonImmutable::instance($moment)
            ->setTimezone(self::TIMEZONE)
            ->startOfDay();
    }

    /**
     * @param  Builder<PageRead>  $query
     */
    public function scopeForDay(Builder $query, string $day): void
    {
        $query->whereDate('day', $day);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Ebook, $this>
     */
    public function ebook(): BelongsTo
    {
        return $this->belongsTo(Ebook::class);
    }
}
