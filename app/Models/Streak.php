<?php

namespace App\Models;

use Database\Factories\StreakFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $current_streak
 * @property int $longest_streak
 * @property Carbon|null $last_read_day
 * @property Carbon|null $last_grace_day Dia em que a folga semanal foi consumida;
 *                                       a semana correspondente é derivada deste dia.
 */
#[Fillable([
    'user_id',
    'current_streak',
    'longest_streak',
    'last_read_day',
    'last_grace_day',
])]
class Streak extends Model
{
    /** @use HasFactory<StreakFactory> */
    use HasFactory;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'current_streak' => 0,
        'longest_streak' => 0,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'current_streak' => 'integer',
            'longest_streak' => 'integer',
            'last_read_day' => 'date',
            'last_grace_day' => 'date',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
