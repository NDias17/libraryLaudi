<?php

namespace Database\\Factories;

use App\\Models\\CouponRule;
use App\\Models\\Medal;
use Illuminate\\Database\\Eloquent\\Factories\\Factory;

/**
 * @extends Factory<CouponRule>
 */
class CouponRuleFactory extends Factory
{
    protected $model = CouponRule::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'minimum_medal_id' => Medal::factory()->streak(5),
            'percentage' => 10,
            'valid_days' => 7,
            'active' => false,
        ];
    }

    public function active(): static
    {
        return $this->state(fn (array $attributes) => [
            'active' => true,
        ]);
    }
}
