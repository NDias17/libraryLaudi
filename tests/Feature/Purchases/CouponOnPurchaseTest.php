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
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class CouponOnPurchaseTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake(PaymentProof::DISK);
    }

    public function test_an_available_coupon_is_reserved_and_the_final_price_is_persisted(): void
    {
        $user = User::factory()->create();
        $ebook = Ebook::factory()->published()->create(['price_kz' => 5000]);
        $coupon = Coupon::factory()
            ->available()
            ->for($user, 'user')
            ->for($ebook, 'ebook')
            ->create(['percentage' => 10]);

        $purchase = app(CreatePurchase::class)->handle($user, $ebook, $coupon->id);

        $this->assertSame($coupon->id, $purchase->coupon_id);
        $this->assertSame(5000, $purchase->original_price_kz);
        $this->assertSame(500, $purchase->discount_kz);
        $this->assertSame(4500, $purchase->final_price_kz);

        $coupon->refresh();

        $this->assertSame(CouponStatus::Reservado, $coupon->status);
        $this->assertSame($purchase->id, $coupon->purchase_id);
        $this->assertNotNull($coupon->reserved_at);
        $this->assertNull($coupon->used_at);
    }

    public function test_rounding_of_the_discount_never_produces_a_negative_total(): void
    {
        $user = User::factory()->create();
        $ebook = Ebook::factory()->published()->create(['price_kz' => 999]);
        $coupon = Coupon::factory()
            ->available()
            ->for($user, 'user')
            ->for($ebook, 'ebook')
            ->create(['percentage' => 100]);

        $purchase = app(CreatePurchase::class)->handle($user, $ebook, $coupon->id);

        $this->assertSame(999, $purchase->discount_kz);
        $this->assertSame(0, $purchase->final_price_kz);
    }

    public function test_a_coupon_from_another_reader_is_rejected(): void
    {
        $user = User::factory()->create();
        $ebook = Ebook::factory()->published()->create();
        $coupon = Coupon::factory()
            ->available()
            ->for(User::factory()->create(), 'user')
            ->for($ebook, 'ebook')
            ->create();

        $this->expectException(PurchaseException::class);
        $this->expectExceptionMessage('Este cupão não está disponível para a tua conta.');

        app(CreatePurchase::class)->handle($user, $ebook, $coupon->id);
    }

    public function test_a_coupon_for_another_ebook_is_rejected(): void
    {
        $user = User::factory()->create();
        $ebook = Ebook::factory()->published()->create();
        $coupon = Coupon::factory()
            ->available()
            ->for($user, 'user')
            ->for(Ebook::factory()->published()->create(), 'ebook')
            ->create();

        $this->expectException(PurchaseException::class);
        $this->expectExceptionMessage('Este cupão não é válido para este Ebook.');

        app(CreatePurchase::class)->handle($user, $ebook, $coupon->id);
    }

    public function test_an_expired_coupon_is_rejected(): void
    {
        $user = User::factory()->create();
        $ebook = Ebook::factory()->published()->create();
        $coupon = Coupon::factory()
            ->expired()
            ->for($user, 'user')
            ->for($ebook, 'ebook')
            ->create();

        $this->expectException(PurchaseException::class);
        $this->expectExceptionMessage('Este cupão terminou a validade.');

        app(CreatePurchase::class)->handle($user, $ebook, $coupon->id);
    }

    public function test_a_used_coupon_is_rejected(): void
    {
        $user = User::factory()->create();
        $ebook = Ebook::factory()->published()->create();
        $coupon = Coupon::factory()
            ->used()
            ->for($user, 'user')
            ->for($ebook, 'ebook')
            ->create();

        // Remove a compra que suportava o estado histórico; o cupão continua
        // marcado como usado e não pode ser aplicado a uma nova compra.
        $coupon->purchase()->firstOrFail()->delete();

        $this->expectException(PurchaseException::class);
        $this->expectExceptionMessage('Este cupão já foi usado ou está reservado noutra compra.');

        app(CreatePurchase::class)->handle($user, $ebook, $coupon->id);
    }

    public function test_a_reserved_coupon_is_rejected(): void
    {
        $user = User::factory()->create();
        $ebook = Ebook::factory()->published()->create();
        $coupon = Coupon::factory()
            ->reserved()
            ->for($user, 'user')
            ->for($ebook, 'ebook')
            ->create();

        // Sem a compra activa associada, o cupão continua reservado e tem de
        // ser recusado por estado, não por já existir uma compra do Ebook.
        $coupon->purchase()->firstOrFail()->delete();

        $this->expectException(PurchaseException::class);
        $this->expectExceptionMessage('Este cupão já foi usado ou está reservado noutra compra.');

        app(CreatePurchase::class)->handle($user, $ebook, $coupon->id);
    }

    public function test_approving_a_purchase_consumes_the_coupon(): void
    {
        $user = User::factory()->create();
        $reviewer = User::factory()->admin()->create();
        $ebook = Ebook::factory()->published()->create(['price_kz' => 5000]);
        $coupon = Coupon::factory()
            ->available()
            ->for($user, 'user')
            ->for($ebook, 'ebook')
            ->create(['percentage' => 10]);

        $purchase = app(CreatePurchase::class)->handle($user, $ebook, $coupon->id);
        $purchase->forceFill(['status' => PurchaseStatus::EmValidacao])->save();

        $purchase->approve($reviewer);

        $coupon->refresh();

        $this->assertSame(PurchaseStatus::Aprovada, $purchase->fresh()->status);
        $this->assertSame(CouponStatus::Usado, $coupon->status);
        $this->assertSame($purchase->id, $coupon->purchase_id);
        $this->assertNotNull($coupon->used_at);
    }

    public function test_rejecting_a_purchase_releases_the_coupon_back_to_the_wallet(): void
    {
        $user = User::factory()->create();
        $reviewer = User::factory()->admin()->create();
        $ebook = Ebook::factory()->published()->create();
        $coupon = Coupon::factory()
            ->available()
            ->for($user, 'user')
            ->for($ebook, 'ebook')
            ->create();

        $purchase = app(CreatePurchase::class)->handle($user, $ebook, $coupon->id);
        $purchase->forceFill(['status' => PurchaseStatus::EmValidacao])->save();

        $purchase->reject($reviewer, 'Comprovativo ilegível.');

        $coupon->refresh();

        $this->assertNull($coupon->status);
        $this->assertNull($coupon->purchase_id);
        $this->assertNull($coupon->reserved_at);
        $this->assertTrue($coupon->isAvailable());
        $this->assertSame($coupon->id, $purchase->fresh()->coupon_id);
    }

    public function test_cancelling_a_purchase_releases_the_coupon(): void
    {
        $user = User::factory()->create();
        $ebook = Ebook::factory()->published()->create();
        $coupon = Coupon::factory()
            ->available()
            ->for($user, 'user')
            ->for($ebook, 'ebook')
            ->create();

        $purchase = app(CreatePurchase::class)->handle($user, $ebook, $coupon->id);

        $purchase->cancel();

        $coupon->refresh();

        $this->assertNull($coupon->status);
        $this->assertNull($coupon->purchase_id);
        $this->assertSame(PurchaseStatus::Cancelada, $purchase->fresh()->status);
    }

    public function test_resubmitting_a_rejected_purchase_reserves_the_coupon_again(): void
    {
        $user = User::factory()->create();
        $reviewer = User::factory()->admin()->create();
        $ebook = Ebook::factory()->published()->create();
        $coupon = Coupon::factory()
            ->available()
            ->for($user, 'user')
            ->for($ebook, 'ebook')
            ->create();

        $purchase = app(CreatePurchase::class)->handle($user, $ebook, $coupon->id);
        $purchase->forceFill(['status' => PurchaseStatus::EmValidacao])->save();
        $purchase->reject($reviewer, 'Comprovativo ilegível.');

        $this->assertNull($coupon->fresh()->status);

        app(SubmitPaymentProof::class)->handle(
            $purchase->fresh(),
            new UploadedFile(
                base_path('tests/Fixtures/pdf/texto-simples.pdf'),
                'comprovativo.pdf',
                'application/pdf',
                null,
                true,
            ),
        );

        $coupon->refresh();

        $this->assertSame(CouponStatus::Reservado, $coupon->status);
        $this->assertSame($purchase->id, $coupon->purchase_id);
        $this->assertSame(PurchaseStatus::EmValidacao, $purchase->fresh()->status);
    }

    public function test_the_checkout_accepts_a_coupon_id_and_exposes_the_discount(): void
    {
        $user = User::factory()->create();
        $ebook = Ebook::factory()->published()->create(['price_kz' => 8000]);
        $coupon = Coupon::factory()
            ->available()
            ->for($user, 'user')
            ->for($ebook, 'ebook')
            ->create(['percentage' => 25]);

        $this->actingAs($user)
            ->get(route('biblioteca.show', $ebook))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('coupon.id', $coupon->id)
                ->where('coupon.discount_kz', 2000)
                ->where('coupon.final_price_kz', 6000),
            );

        $this->actingAs($user)
            ->post(route('purchases.store', $ebook), ['coupon_id' => $coupon->id])
            ->assertRedirect();

        $purchase = Purchase::query()->firstOrFail();

        $this->assertSame($coupon->id, $purchase->coupon_id);
        $this->assertSame(2000, $purchase->discount_kz);
        $this->assertSame(6000, $purchase->final_price_kz);
    }

    public function test_resubmitting_after_the_coupon_expires_is_blocked_without_changing_the_purchase(): void
    {
        $user = User::factory()->create();
        $reviewer = User::factory()->admin()->create();
        $ebook = Ebook::factory()->published()->create(['price_kz' => 5000]);
        $coupon = Coupon::factory()
            ->available()
            ->for($user, 'user')
            ->for($ebook, 'ebook')
            ->create(['percentage' => 50]);

        $purchase = app(CreatePurchase::class)->handle($user, $ebook, $coupon->id);
        $purchase->forceFill(['status' => PurchaseStatus::EmValidacao])->save();
        $purchase->reject($reviewer, 'Comprovativo ilegível.');

        $coupon->forceFill([
            'valid_from' => now()->subDays(2),
            'valid_until' => now()->subHour(),
        ])->save();

        try {
            app(SubmitPaymentProof::class)->handle(
                $purchase->fresh(),
                new UploadedFile(
                    base_path('tests/Fixtures/pdf/texto-simples.pdf'),
                    'comprovativo.pdf',
                    'application/pdf',
                    null,
                    true,
                ),
            );

            $this->fail('A re-submissão devia ter sido bloqueada.');
        } catch (PurchaseException $exception) {
            $this->assertSame('Este cupão terminou a validade.', $exception->getMessage());
        }

        $this->assertSame(PurchaseStatus::Rejeitada, $purchase->fresh()->status);
        $this->assertDatabaseCount('payment_proofs', 0);

        $coupon->refresh();

        $this->assertNull($coupon->status);
        $this->assertNull($coupon->purchase_id);
        $this->assertSame($purchase->coupon_id, $coupon->id);
    }

    public function test_resubmitting_with_the_coupon_reserved_by_another_purchase_is_blocked(): void
    {
        $user = User::factory()->create();
        $reviewer = User::factory()->admin()->create();
        $ebook = Ebook::factory()->published()->create(['price_kz' => 5000]);
        $coupon = Coupon::factory()
            ->available()
            ->for($user, 'user')
            ->for($ebook, 'ebook')
            ->create(['percentage' => 50]);

        $purchase = app(CreatePurchase::class)->handle($user, $ebook, $coupon->id);
        $purchase->forceFill(['status' => PurchaseStatus::EmValidacao])->save();
        $purchase->reject($reviewer, 'Comprovativo ilegível.');

        $otherPurchase = Purchase::factory()
            ->for($user, 'user')
            ->for($ebook, 'ebook')
            ->create();

        $coupon->forceFill([
            'status' => CouponStatus::Reservado,
            'purchase_id' => $otherPurchase->id,
            'reserved_at' => now(),
        ])->save();

        try {
            app(SubmitPaymentProof::class)->handle(
                $purchase->fresh(),
                new UploadedFile(
                    base_path('tests/Fixtures/pdf/texto-simples.pdf'),
                    'comprovativo.pdf',
                    'application/pdf',
                    null,
                    true,
                ),
            );

            $this->fail('A re-submissão devia ter sido bloqueada.');
        } catch (PurchaseException $exception) {
            $this->assertSame('Este cupão já foi usado ou está reservado noutra compra.', $exception->getMessage());
        }

        $this->assertSame(PurchaseStatus::Rejeitada, $purchase->fresh()->status);
        $this->assertDatabaseCount('payment_proofs', 0);
        $this->assertSame($otherPurchase->id, $coupon->fresh()->purchase_id);
    }

    public function test_the_checkout_can_create_a_purchase_without_applying_the_coupon(): void
    {
        $user = User::factory()->create();
        $ebook = Ebook::factory()->published()->create(['price_kz' => 8000]);
        $coupon = Coupon::factory()
            ->available()
            ->for($user, 'user')
            ->for($ebook, 'ebook')
            ->create(['percentage' => 25]);

        $this->actingAs($user)
            ->post(route('purchases.store', $ebook), ['coupon_id' => null])
            ->assertRedirect();

        $purchase = Purchase::query()->firstOrFail();

        $this->assertNull($purchase->coupon_id);
        $this->assertSame(0, $purchase->discount_kz);
        $this->assertSame(8000, $purchase->final_price_kz);
        $this->assertTrue($coupon->fresh()->isAvailable());
    }

    public function test_the_purchase_page_shows_the_coupon_percentage_and_discount(): void
    {
        $user = User::factory()->create();
        $ebook = Ebook::factory()->published()->create(['price_kz' => 8000]);
        $coupon = Coupon::factory()
            ->available()
            ->for($user, 'user')
            ->for($ebook, 'ebook')
            ->create(['percentage' => 25]);

        $purchase = app(CreatePurchase::class)->handle($user, $ebook, $coupon->id);

        $this->actingAs($user)
            ->get(route('purchases.show', $purchase))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('purchase.discount_kz', 2000)
                ->where('purchase.final_price_kz', 6000)
                ->where('purchase.coupon.percentage', 25)
                ->where('purchase.coupon.code', $coupon->code),
            );
    }

    public function test_a_coupon_is_not_offered_when_the_reader_already_has_an_active_or_approved_purchase(): void
    {
        $user = User::factory()->create();
        $ebook = Ebook::factory()->published()->create();
        Coupon::factory()
            ->available()
            ->for($user, 'user')
            ->for($ebook, 'ebook')
            ->create();

        Purchase::factory()
            ->emValidacao()
            ->for($user, 'user')
            ->for($ebook, 'ebook')
            ->create();

        $this->actingAs($user)
            ->get(route('biblioteca.show', $ebook))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('coupon', null));
    }

    public function test_cancelling_a_rejected_purchase_allows_a_new_purchase_without_the_coupon(): void
    {
        $user = User::factory()->create();
        $reviewer = User::factory()->admin()->create();
        $ebook = Ebook::factory()->published()->create(['price_kz' => 5000]);
        $coupon = Coupon::factory()
            ->available()
            ->for($user, 'user')
            ->for($ebook, 'ebook')
            ->create(['percentage' => 50]);

        $purchase = app(CreatePurchase::class)->handle($user, $ebook, $coupon->id);
        $purchase->forceFill(['status' => PurchaseStatus::EmValidacao])->save();
        $purchase->reject($reviewer, 'Comprovativo ilegível.');

        $this->actingAs($user)
            ->post(route('purchases.cancel', $purchase))
            ->assertRedirect(route('biblioteca.show', $ebook));

        $this->assertSame(PurchaseStatus::Cancelada, $purchase->fresh()->status);

        $this->actingAs($user)
            ->post(route('purchases.store', $ebook))
            ->assertRedirect();

        $newPurchase = Purchase::query()->latest('id')->firstOrFail();

        $this->assertNotSame($purchase->id, $newPurchase->id);
        $this->assertNull($newPurchase->coupon_id);
        $this->assertSame(5000, $newPurchase->final_price_kz);
        $this->assertTrue($coupon->fresh()->isAvailable());
    }

    public function test_a_reader_cannot_cancel_someone_elses_purchase(): void
    {
        $purchase = Purchase::factory()->rejected()->create();

        $this->actingAs(User::factory()->create())
            ->post(route('purchases.cancel', $purchase))
            ->assertForbidden();
    }

    public function test_approving_a_purchase_whose_coupon_is_no_longer_reserved_is_blocked(): void
    {
        $user = User::factory()->create();
        $reviewer = User::factory()->admin()->create();
        $ebook = Ebook::factory()->published()->create(['price_kz' => 5000]);
        $coupon = Coupon::factory()
            ->available()
            ->for($user, 'user')
            ->for($ebook, 'ebook')
            ->create(['percentage' => 50]);

        $purchase = Purchase::factory()
            ->emValidacao()
            ->for($user, 'user')
            ->for($ebook, 'ebook')
            ->create([
                'coupon_id' => $coupon->id,
                'original_price_kz' => 5000,
                'discount_kz' => 2500,
                'final_price_kz' => 2500,
            ]);

        try {
            $purchase->approve($reviewer);

            $this->fail('A aprovação devia ter sido bloqueada.');
        } catch (PurchaseException $exception) {
            $this->assertSame(
                'A reserva do cupão desta compra já não é válida.',
                $exception->getMessage(),
            );
        }

        $this->assertSame(PurchaseStatus::EmValidacao, $purchase->fresh()->status);
        $this->assertTrue($coupon->fresh()->isAvailable());
    }

    public function test_an_ineligible_coupon_returns_a_clear_error(): void
    {
        $user = User::factory()->create();
        $ebook = Ebook::factory()->published()->create();
        $coupon = Coupon::factory()
            ->expired()
            ->for($user, 'user')
            ->for($ebook, 'ebook')
            ->create();

        $this->actingAs($user)
            ->from(route('biblioteca.show', $ebook))
            ->post(route('purchases.store', $ebook), ['coupon_id' => $coupon->id])
            ->assertRedirect(route('biblioteca.show', $ebook))
            ->assertSessionHas('error', 'Este cupão terminou a validade.');

        $this->assertDatabaseCount('purchases', 0);
    }
}
