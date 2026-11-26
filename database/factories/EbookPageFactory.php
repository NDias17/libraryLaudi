<?php

namespace Database\Factories;

use App\Models\Ebook;
use App\Models\EbookPage;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EbookPage>
 */
class EbookPageFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'ebook_id' => Ebook::factory(),
            'number' => fake()->numberBetween(1, 1000),
            'width' => fake()->numberBetween(300, 1200),
            'height' => fake()->numberBetween(400, 1600),
            'file_path' => 'pages/'.fake()->uuid().'.pdf',
        ];
    }
}
