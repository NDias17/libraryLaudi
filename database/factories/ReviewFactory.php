<?php

namespace Database\\Factories;

use App\\Models\\Ebook;
use App\\Models\\Review;
use App\\Models\\User;
use Illuminate\\Database\\Eloquent\\Factories\\Factory;

/**
 * @extends Factory<Review>
 */
class ReviewFactory extends Factory
{
    protected $model = Review::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'ebook_id' => Ebook::factory()->published(),
            'rating' => fake()->numberBetween(1, 5),
            'comment' => fake()->optional()->sentence(),
            'hidden_at' => null,
            'hidden_reason' => null,
        ];
    }

    public function hidden(?string $reason = 'Conteúdo em revisão.'): static
    {
        return $this->state(fn (array $attributes) => [
            'hidden_at' => now(),
            'hidden_reason' => $reason,
        ]);
    }
}
