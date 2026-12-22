<?php

namespace App\Models;

use App\Enums\CouponStatus;
use Database\Factories\CouponFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property string $code
 * @property int $percentage
 * @property Carbon $valid_from
 * @property Carbon $valid_until
 * @property CouponStatus|null $status
 * @property int|null $purchase_id
 * @property Carbon|null $reserved_at
 * @property Carbon|null $used_at
 */
#[Fillable([
    'coupon_rule_id',
    'user_id',
    'ebook_id',
    'code',
    'percentage',
    'valid_from',
    'valid_until',
])]
class Coupon extends Model
{
    /** @use HasFactory<CouponFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'percentage' => 'integer',
            'valid_from' => 'datetime',
            'valid_until' => 'datetime',
            'status' => CouponStatus::class,
            'reserved_at' => 'datetime',
            'used_at' => 'datetime',
        ];
    }

    /**
     * Available/expired are derived; only reserved/used are persisted.
     */
    public function isAvailable(): bool
    {
        return $this->status === null
            && now()->greaterThanOrEqualTo($this->valid_from)
            && now()->lessThan($this->valid_until);
    }

    public function isExpired(): bool
    {
        return $this->status === null && now()->greaterThanOrEqualTo($this->valid_until);
    }

    public function isWithinValidity(): bool
    {
        return now()->greaterThanOrEqualTo($this->valid_from)
            && now()->lessThan($this->valid_until);
    }

    /**
     * Desconto em Kz calculado sempre no servidor.
     */
    public function discountFor(int $priceKz): int
    {
        return (int) round($priceKz * $this->percentage / 100);
    }

    /**
     * @return BelongsTo<CouponRule, $this>
     */
    public function couponRule(): BelongsTo
    {
        return $this->belongsTo(CouponRule::class);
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
     * @return BelongsTo<Purchase, $this>
     */
    public function purchase(): BelongsTo
    {
        return $this->belongsTo(Purchase::class);
    }
}
