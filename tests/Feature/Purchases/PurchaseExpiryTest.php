<?php

namespace Tests\Feature\Purchases;

use App\Enums\CouponStatus;
use App\Enums\PurchaseStatus;
use App\Exceptions\Purchases\PurchaseException;
use App\Models\Coupon;
use App\Models\Ebook;
use App\Models\PaymentProof;
use App\Models\Purchase;
use App\Models\User;
use App\Services\Purchases\CreatePurchase;
use App\Services\Purchases\SubmitPaymentProof;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PurchaseExpiryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake(PaymentProof::DISK);
    }

    public function test_creating_a_purchase_sets_the_proof_deadline(): void
    {
        config()->set('purchases.proof_deadline_hours', 24);

        $user = User::factory()->create();
        $ebook = Ebook::factory()->published()->create(['price_kz' => 5000]);

        $purchase = app(CreatePurchase::class)->handle($user, $ebook);

        $this->assertNotNull($purchase->expires_at);
        $this->assertTrue(
            $purchase->expires_at->between(now()->addHours(23), now()->addHours(25)),
        );
    }

    public function test_the_command_cancels_an_expired_purchase_and_releases_the_coupon(): void
    {
        [$purchase, $coupon] = $this->reservedPurchase(now()->subMinute());

        $this->artisan('purchases:expire')
            ->expectsOutputToContain('1 compra(s) cancelada(s)')
            ->assertSuccessful();

        $this->assertSame(PurchaseStatus::Cancelada, $purchase->fresh()->status);

        $coupon->refresh();

        $this->assertNull($coupon->status);
        $this->assertNull($coupon->purchase_id);
        $this->assertNull($coupon->reserved_at);
    }

    public function test_the_command_keeps_a_purchase_that_is_still_within_the_deadline(): void
    {
        [$purchase, $coupon] = $this->reservedPurchase(now()->addHour());

        $this->artisan('purchases:expire')
            ->expectsOutputToContain('0 compra(s) cancelada(s)')
            ->assertSuccessful();

        $this->assertSame(PurchaseStatus::AguardaComprovativo, $purchase->fresh()->status);
        $this->assertSame(CouponStatus::Reservado, $coupon->fresh()->status);
        $this->assertSame($purchase->id, $coupon->fresh()->purchase_id);
    }

    public function test_legacy_purchases_without_expires_at_use_the_creation_time_as_deadline(): void
    {
        config()->set('purchases.proof_deadline_hours', 48);

        [$purchase, $coupon] = $this->reservedPurchase(null, now()->subHours(49));

        $this->artisan('purchases:expire')->assertSuccessful();

        $this->assertSame(PurchaseStatus::Cancelada, $purchase->fresh()->status);
        $this->assertNull($coupon->fresh()->purchase_id);
    }

    public function test_submitting_a_proof_after_the_deadline_is_blocked_without_persisting_it(): void
    {
        [$purchase, $coupon] = $this->reservedPurchase(now()->subMinute());

        try {
            app(SubmitPaymentProof::class)->handle($purchase, new UploadedFile(
                base_path('tests/Fixtures/pdf/texto-simples.pdf'),
                'comprovativo.pdf',
                'application/pdf',
                null,
                true,
            ));

            $this->fail('O comprovativo fora do prazo devia ter sido recusado.');
        } catch (PurchaseException $exception) {
            $this->assertSame(
                'O prazo para submeter o comprovativo terminou. Inicia uma nova compra.',
                $exception->getMessage(),
            );
        }

        $this->assertSame(PurchaseStatus::AguardaComprovativo, $purchase->fresh()->status);
        $this->assertDatabaseCount('payment_proofs', 0);
        $this->assertSame(CouponStatus::Reservado, $coupon->fresh()->status);

        // O scheduler trata da transição efectiva e da libertação.
        $this->artisan('purchases:expire')->assertSuccessful();

        $this->assertSame(PurchaseStatus::Cancelada, $purchase->fresh()->status);
        $this->assertNull($coupon->fresh()->purchase_id);
    }

    /**
     * @return array{0: Purchase, 1: Coupon}
     */
    private function reservedPurchase(?Carbon $expiresAt, ?Carbon $createdAt = null): array
    {
        $user = User::factory()->create();
        $ebook = Ebook::factory()->published()->create(['price_kz' => 5000]);
        $coupon = Coupon::factory()
            ->available()
            ->for($user, 'user')
            ->for($ebook, 'ebook')
            ->create(['percentage' => 20]);

        $attributes = [
            'user_id' => $user->id,
            'ebook_id' => $ebook->id,
            'coupon_id' => $coupon->id,
            'original_price_kz' => 5000,
            'discount_kz' => 1000,
            'final_price_kz' => 4000,
            'expires_at' => $expiresAt,
        ];

        if ($createdAt !== null) {
            $attributes['created_at'] = $createdAt;
        }

        $purchase = Purchase::factory()->create($attributes);

        $coupon->forceFill([
            'status' => CouponStatus::Reservado,
            'purchase_id' => $purchase->id,
            'reserved_at' => now()->subHour(),
        ])->save();

        return [$purchase, $coupon];
    }
}
