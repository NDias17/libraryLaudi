<?php

namespace Database\Factories;

use App\Enums\PurchaseStatus;
use App\Models\Ebook;
use App\Models\Purchase;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Purchase>
 */
class PurchaseFactory extends Factory
{
    protected $model = Purchase::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $price = fake()->numberBetween(1000, 50000);

        return [
            'user_id' => User::factory(),
            'ebook_id' => Ebook::factory()->published(),
            'reference_code' => 'LM-'.fake()->unique()->numerify('########'),
            'original_price_kz' => $price,
            'discount_kz' => 0,
            'final_price_kz' => $price,
            'status' => PurchaseStatus::AguardaComprovativo,
            'rejection_reason' => null,
            'reviewed_by' => null,
            'reviewed_at' => null,
            'expires_at' => now()->addHours(Purchase::proofDeadlineHours()),
        ];
    }

    public function emValidacao(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => PurchaseStatus::EmValidacao,
        ]);
    }

    public function approved(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => PurchaseStatus::Aprovada,
            'reviewed_by' => User::factory()->admin(),
            'reviewed_at' => now(),
        ]);
    }

    public function rejected(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => PurchaseStatus::Rejeitada,
            'rejection_reason' => 'Comprovativo ilegível.',
            'reviewed_by' => User::factory()->admin(),
            'reviewed_at' => now(),
        ]);
    }

    public function cancelled(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => PurchaseStatus::Cancelada,
        ]);
    }
}
