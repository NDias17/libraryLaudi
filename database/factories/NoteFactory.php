<?php

namespace Database\Factories;

use App\Enums\NoteColor;
use App\Models\Ebook;
use App\Models\Note;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Note>
 */
class NoteFactory extends Factory
{
    protected $model = Note::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'ebook_id' => Ebook::factory()->published(),
            'page' => fake()->numberBetween(1, 20),
            'color' => fake()->randomElement(NoteColor::cases()),
            'selected_text' => fake()->sentence(),
            'position' => [
                [
                    'x' => 0.12,
                    'y' => 0.24,
                    'width' => 0.46,
                    'height' => 0.05,
                ],
            ],
            'body' => fake()->paragraph(),
        ];
    }

    public function pageNote(): static
    {
        return $this->state(fn (array $attributes) => [
            'selected_text' => null,
            'position' => null,
        ]);
    }

    public function selection(): static
    {
        return $this->state(fn (array $attributes) => [
            'selected_text' => fake()->sentence(),
            'position' => [
                [
                    'x' => 0.12,
                    'y' => 0.24,
                    'width' => 0.46,
                    'height' => 0.05,
                ],
            ],
        ]);
    }

    public function color(NoteColor $color): static
    {
        return $this->state(fn (array $attributes) => [
            'color' => $color,
        ]);
    }
}
