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
        $this->expectExceptionMessage('Este cupão não pertence à tua conta.');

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
