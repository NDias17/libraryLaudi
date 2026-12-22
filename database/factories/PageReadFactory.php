<?php

namespace Database\Factories;

use App\Models\Ebook;
use App\Models\PageRead;
use App\Models\User;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PageRead>
 */
class PageReadFactory extends Factory
{
    protected $model = PageRead::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'ebook_id' => Ebook::factory()->published(),
            'page' => fake()->numberBetween(1, 50),
            'day' => PageRead::dayFor(now())->toDateString(),
        ];
    }

    public function atPage(int $page): static
    {
        return $this->state(fn (array $attributes) => [
            'page' => $page,
        ]);
    }

    public function onDay(DateTimeInterface|string $day): static
    {
        $value = $day instanceof DateTimeInterface
            ? PageRead::dayFor($day)->toDateString()
            : $day;

        return $this->state(fn (array $attributes) => [
            'day' => $value,
        ]);
    }
}
