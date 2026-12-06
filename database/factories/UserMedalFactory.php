<?php

namespace Database\Factories;

use App\Models\Medal;
use App\Models\User;
use App\Models\UserMedal;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<UserMedal>
 */
class UserMedalFactory extends Factory
{
    protected $model = UserMedal::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'medal_id' => Medal::factory(),
            'earned_at' => now(),
        ];
    }
}
