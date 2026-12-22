<?php

namespace Database\Factories;

use App\Models\PageRead;
use App\Models\Streak;
use App\Models\User;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Streak>
 */
class StreakFactory extends Factory
{
    protected $model = Streak::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'current_streak' => 0,
            'longest_streak' => 0,
            'last_read_day' => null,
            'last_grace_day' => null,
        ];
    }

    public function active(int $current, ?int $longest = null): static
    {
        return $this->state(fn (array $attributes) => [
            'current_streak' => $current,
            'longest_streak' => $longest ?? $current,
            'last_read_day' => PageRead::dayFor(now())->toDateString(),
        ]);
    }

    public function usedGraceOn(DateTimeInterface|string $day): static
    {
        $value = $day instanceof DateTimeInterface
            ? PageRead::dayFor($day)->toDateString()
            : $day;

        return $this->state(fn (array $attributes) => [
            'last_grace_day' => $value,
        ]);
    }
}
