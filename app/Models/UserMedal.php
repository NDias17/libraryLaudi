<?php

namespace App\Models;

use Database\Factories\UserMedalFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property Carbon $earned_at
 */
#[Fillable([
    'user_id',
    'medal_id',
    'earned_at',
])]
class UserMedal extends Model
{
    /** @use HasFactory<UserMedalFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'earned_at' => 'datetime',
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
     * @return BelongsTo<Medal, $this>
     */
    public function medal(): BelongsTo
    {
        return $this->belongsTo(Medal::class);
    }
}
