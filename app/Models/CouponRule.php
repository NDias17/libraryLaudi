<?php

namespace App\\Models;

use Database\\Factories\\CouponRuleFactory;
use Illuminate\\Database\\Eloquent\\Attributes\\Fillable;
use Illuminate\\Database\\Eloquent\\Factories\\HasFactory;
use Illuminate\\Database\\Eloquent\\Model;
use Illuminate\\Database\\Eloquent\\Relations\\BelongsTo;
use Illuminate\\Database\\Eloquent\\Relations\\HasMany;

/**
 * @property int $percentage
 * @property int $valid_days
 * @property bool $active
 */
#[Fillable([
    'minimum_medal_id',
    'percentage',
    'valid_days',
    'active',
])]
class CouponRule extends Model
{
    /** @use HasFactory<CouponRuleFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'percentage' => 'integer',
            'valid_days' => 'integer',
            'active' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Medal, $this>
     */
    public function minimumMedal(): BelongsTo
    {
        return $this->belongsTo(Medal::class, 'minimum_medal_id');
    }

    /**
     * @return HasMany<Coupon, $this>
     */
    public function coupons(): HasMany
    {
        return $this->hasMany(Coupon::class);
    }
}
