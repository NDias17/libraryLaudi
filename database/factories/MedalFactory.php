<?php

namespace Database\Factories;

use App\Enums\MedalType;
use App\Models\Medal;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Medal>
 */
class MedalFactory extends Factory
{
    protected $model = Medal::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => 'medal_'.fake()->unique()->numerify('#####'),
            'name' => fake()->words(2, true),
            'type' => MedalType::Volume,
            'threshold' => 100,
            'icon' => 'seal',
        ];
    }

    public function streak(int $threshold = 5): static
    {
        $names = [
            5 => 'Cinco dias',
            10 => 'Dez dias',
            20 => 'Vinte dias',
            30 => 'Trinta dias',
            60 => 'Sessenta dias',
            100 => 'Cem dias',
        ];

        return $this->state(fn (array $attributes) => [
            'code' => "streak_{$threshold}",
            'name' => $names[$threshold] ?? "Sequência de {$threshold} dias",
            'type' => MedalType::Sequencia,
            'threshold' => $threshold,
            'icon' => 'flame',
        ]);
    }

    public function volume(int $threshold = 100): static
    {
        return $this->state(fn (array $attributes) => [
            'code' => "volume_{$threshold}_pages",
            'name' => "{$threshold} páginas",
            'type' => MedalType::Volume,
            'threshold' => $threshold,
            'icon' => 'award',
        ]);
    }

    public function firstPage(): static
    {
        return $this->state(fn (array $attributes) => [
            'code' => 'volume_first_page',
            'name' => 'Primeira página',
            'type' => MedalType::Volume,
            'threshold' => null,
            'icon' => 'page',
        ]);
    }

    public function firstBook(): static
    {
        return $this->state(fn (array $attributes) => [
            'code' => 'volume_first_book',
            'name' => 'Primeiro livro',
            'type' => MedalType::Volume,
            'threshold' => null,
            'icon' => 'book',
        ]);
    }
}
