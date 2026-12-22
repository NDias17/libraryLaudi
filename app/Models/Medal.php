<?php

namespace App\Models;

use App\Enums\MedalType;
use Database\Factories\MedalFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property MedalType $type
 * @property int|null $threshold
 */
#[Fillable([
    'code',
    'name',
    'type',
    'threshold',
    'icon',
])]
class Medal extends Model
{
    /** @use HasFactory<MedalFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => MedalType::class,
            'threshold' => 'integer',
        ];
    }

    /**
     * @param  Builder<Medal>  $query
     */
    public function scopeOfType(Builder $query, MedalType $type): void
    {
        $query->where('type', $type);
    }

    /**
     * @return HasMany<CouponRule, $this>
     */
    public function couponRules(): HasMany
    {
        return $this->hasMany(CouponRule::class, 'minimum_medal_id');
    }

    /**
     * @return HasMany<UserMedal, $this>
     */
    public function userMedals(): HasMany
    {
        return $this->hasMany(UserMedal::class);
    }
}
