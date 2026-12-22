<?php

namespace Tests\Feature\Purchases;

use App\Enums\PurchaseStatus;
use App\Exceptions\Purchases\PurchaseException;
use App\Models\Ebook;
use App\Models\Purchase;
use App\Models\User;
use App\Services\Purchases\CreatePurchase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CreatePurchaseTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_reader_can_create_a_purchase_for_a_published_ebook(): void
    {
        $user = User::factory()->create();
        $ebook = Ebook::factory()->published()->create(['price_kz' => 5000]);

        $purchase = app(CreatePurchase::class)->handle($user, $ebook);

        $this->assertTrue($purchase->user->is($user));
        $this->assertTrue($purchase->ebook->is($ebook));
        $this->assertSame(PurchaseStatus::AguardaComprovativo, $purchase->status);
        $this->assertSame(5000, $purchase->original_price_kz);
        $this->assertSame(0, $purchase->discount_kz);
        $this->assertSame(5000, $purchase->final_price_kz);
        $this->assertMatchesRegularExpression('/^LM-[A-Z0-9]{8}$/', $purchase->reference_code);
        $this->assertDatabaseCount('purchases', 1);
    }

    public function test_an_unpublished_ebook_cannot_be_purchased(): void
    {
        $user = User::factory()->create();
        $ebook = Ebook::factory()->create();

        $this->expectException(PurchaseException::class);

        app(CreatePurchase::class)->handle($user, $ebook);
    }

    public function test_an_approved_purchase_blocks_a_new_purchase(): void
    {
        $user = User::factory()->create();
        $ebook = Ebook::factory()->published()->create();
        Purchase::factory()->approved()->for($user, 'user')->for($ebook, 'ebook')->create();

        $this->expectException(PurchaseException::class);

        app(CreatePurchase::class)->handle($user, $ebook);
    }

    public function test_an_active_purchase_blocks_a_new_purchase(): void
    {
        $user = User::factory()->create();
        $ebook = Ebook::factory()->published()->create();
        Purchase::factory()->emValidacao()->for($user, 'user')->for($ebook, 'ebook')->create();

        $this->expectException(PurchaseException::class);

        app(CreatePurchase::class)->handle($user, $ebook);
    }

    public function test_a_rejected_purchase_is_reused_for_resubmission(): void
    {
        $user = User::factory()->create();
        $ebook = Ebook::factory()->published()->create();
        $rejected = Purchase::factory()
            ->rejected()
            ->for($user, 'user')
            ->for($ebook, 'ebook')
            ->create();

        $purchase = app(CreatePurchase::class)->handle($user, $ebook);

        $this->assertTrue($purchase->is($rejected));
        $this->assertSame(PurchaseStatus::Rejeitada, $purchase->status);
        $this->assertDatabaseCount('purchases', 1);
    }

    public function test_a_cancelled_purchase_allows_a_new_purchase(): void
    {
        $user = User::factory()->create();
        $ebook = Ebook::factory()->published()->create();
        $cancelled = Purchase::factory()
            ->cancelled()
            ->for($user, 'user')
            ->for($ebook, 'ebook')
            ->create();

        $purchase = app(CreatePurchase::class)->handle($user, $ebook);

        $this->assertFalse($purchase->is($cancelled));
        $this->assertSame(PurchaseStatus::AguardaComprovativo, $purchase->status);
        $this->assertNotSame($cancelled->reference_code, $purchase->reference_code);
        $this->assertDatabaseCount('purchases', 2);
    }

    public function test_the_price_is_snapshotted_at_purchase_time(): void
    {
        $user = User::factory()->create();
        $ebook = Ebook::factory()->published()->create(['price_kz' => 7500]);

        $purchase = app(CreatePurchase::class)->handle($user, $ebook);

        $ebook->forceFill(['price_kz' => 9000])->save();

        $this->assertSame(7500, $purchase->fresh()->final_price_kz);
    }

    public function test_reference_codes_are_unique_between_purchases(): void
    {
        $user = User::factory()->create();
        $firstEbook = Ebook::factory()->published()->create();
        $secondEbook = Ebook::factory()->published()->create();

        $first = app(CreatePurchase::class)->handle($user, $firstEbook);
        $second = app(CreatePurchase::class)->handle($user, $secondEbook);

        $this->assertNotSame($first->reference_code, $second->reference_code);
    }
}
