<?php

namespace App\Models;

use App\Enums\NoteColor;
use Database\Factories\NoteFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property NoteColor $color
 * @property int $page
 * @property string|null $selected_text
 * @property array<int, array{x: float, y: float, width: float, height: float}>|null $position
 * @property string|null $body
 */
#[Fillable([
    'user_id',
    'ebook_id',
    'page',
    'color',
    'selected_text',
    'position',
    'body',
])]
class Note extends Model
{
    /** @use HasFactory<NoteFactory> */
    use HasFactory;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'color' => NoteColor::Sand->value,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'page' => 'integer',
            'color' => NoteColor::class,
            'position' => 'array',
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

    /**
     * Uma nota sem texto seleccionado é uma nota da página inteira.
     */
    public function isPageNote(): bool
    {
        return $this->selected_text === null;
    }
}
