<?php

namespace Database\Factories;

use App\Enums\EbookStatus;
use App\Models\Ebook;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Ebook>
 */
class EbookFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $pageCount = fake()->numberBetween(5, 60);

        return [
            'slug' => fake()->unique()->slug(3),
            'title' => fake()->sentence(4),
            'description' => fake()->paragraph(),
            'cover_path' => null,
            'price_kz' => fake()->numberBetween(1000, 50000),
            'page_count' => $pageCount,
            'preview_pages' => fake()->numberBetween(1, min(5, $pageCount)),
            'status' => EbookStatus::Rascunho,
            'published_at' => null,
            'original_path' => null,
        ];
    }

    public function processing(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => EbookStatus::AProcessar,
        ]);
    }

    public function published(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => EbookStatus::Publicado,
            'published_at' => now(),
            'first_published_at' => now(),
        ]);
    }
}
