<?php

namespace App\Models;

use Database\Factories\ReadingProgressFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $last_page
 * @property Carbon|null $completed_at
 */
#[Fillable([
    'user_id',
    'ebook_id',
    'last_page',
    'completed_at',
])]
class ReadingProgress extends Model
{
    /** @use HasFactory<ReadingProgressFactory> */
    use HasFactory;

    /**
     * «Progress» é incontável, mas declarar a tabela evita ambiguidade entre
     * a convenção do Eloquent e o nome usado nas consultas.
     *
     * @var string
     */
    protected $table = 'reading_progress';

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'last_page' => 1,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'last_page' => 'integer',
            'completed_at' => 'datetime',
        ];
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

    public function isCompleted(): bool
    {
        return $this->completed_at !== null;
    }

    public function markCompleted(): void
    {
        if ($this->isCompleted()) {
            return;
        }

        $this->forceFill([
            'completed_at' => now(),
        ])->save();
    }

    public function reopen(): void
    {
        if (! $this->isCompleted()) {
            return;
        }

        $this->forceFill([
            'completed_at' => null,
        ])->save();
    }
}
