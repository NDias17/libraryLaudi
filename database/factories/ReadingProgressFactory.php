<?php

namespace Database\Factories;

use App\Models\Ebook;
use App\Models\ReadingProgress;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ReadingProgress>
 */
class ReadingProgressFactory extends Factory
{
    protected $model = ReadingProgress::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'ebook_id' => Ebook::factory()->published(),
            'last_page' => fake()->numberBetween(1, 20),
            'completed_at' => null,
        ];
    }

    public function completed(): static
    {
        return $this->state(fn (array $attributes) => [
            'completed_at' => now(),
        ]);
    }

    public function atPage(int $page): static
    {
        return $this->state(fn (array $attributes) => [
            'last_page' => $page,
        ]);
    }
}
