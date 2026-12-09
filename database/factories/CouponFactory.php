<?php

namespace Database\Factories;

use App\Enums\CouponStatus;
use App\Models\Coupon;
use App\Models\CouponRule;
use App\Models\Ebook;
use App\Models\Purchase;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Coupon>
 */
class CouponFactory extends Factory
{
    protected $model = Coupon::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'coupon_rule_id' => CouponRule::factory(),
            'user_id' => User::factory(),
            'ebook_id' => Ebook::factory()->published(),
            'code' => 'LM-'.Str::upper(Str::random(16)),
            'percentage' => 10,
            'valid_from' => now()->subMinute(),
            'valid_until' => now()->addDays(7),
            'status' => null,
            'purchase_id' => null,
            'reserved_at' => null,
            'used_at' => null,
        ];
    }

    public function available(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => null,
            'valid_from' => now()->subMinute(),
            'valid_until' => now()->addDays(7),
            'purchase_id' => null,
            'reserved_at' => null,
            'used_at' => null,
        ]);
    }

    public function reserved(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => CouponStatus::Reservado,
            'valid_from' => now()->subDays(2),
            'valid_until' => now()->subDay(),
            'reserved_at' => now()->subHour(),
            'used_at' => null,
        ])->afterCreating(function (Coupon $coupon): void {
            if ($coupon->purchase_id !== null) {
                return;
            }

            $purchase = Purchase::factory()
                ->for($coupon->user, 'user')
                ->for($coupon->ebook, 'ebook')
                ->create();

            $coupon->forceFill(['purchase_id' => $purchase->id])->save();
            $purchase->forceFill(['coupon_id' => $coupon->id])->save();
        });
    }

    public function used(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => CouponStatus::Usado,
            'valid_from' => now()->subDays(3),
            'valid_until' => now()->subDay(),
            'reserved_at' => now()->subDays(2),
            'used_at' => now()->subHour(),
        ])->afterCreating(function (Coupon $coupon): void {
            if ($coupon->purchase_id !== null) {
                return;
            }

            $purchase = Purchase::factory()
                ->approved()
                ->for($coupon->user, 'user')
                ->for($coupon->ebook, 'ebook')
                ->create();

            $coupon->forceFill(['purchase_id' => $purchase->id])->save();
            $purchase->forceFill(['coupon_id' => $coupon->id])->save();
        });
    }

    public function expired(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => null,
            'valid_from' => now()->subDays(8),
            'valid_until' => now()->subDay(),
            'purchase_id' => null,
            'reserved_at' => null,
            'used_at' => null,
        ]);
    }
}
