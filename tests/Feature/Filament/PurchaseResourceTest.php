<?php

namespace Tests\Feature\Filament;

use App\Enums\CouponStatus;
use App\Enums\PurchaseStatus;
use App\Filament\Resources\Purchases\Pages\ListPurchases;
use App\Filament\Resources\Purchases\Pages\ViewPurchase;
use App\Models\Coupon;
use App\Models\PaymentProof;
use App\Models\Purchase;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class PurchaseResourceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel(Filament::getPanel('admin'));
        Storage::fake(PaymentProof::DISK);
    }

    public function test_admin_and_developer_can_list_purchases(): void
    {
        $purchase = Purchase::factory()->emValidacao()->create(['reference_code' => 'LM-ABC12345']);

        $this->actingAs(User::factory()->admin()->create())
            ->get('/painel/purchases')
            ->assertOk()
            ->assertSee('LM-ABC12345');

        $this->actingAs(User::factory()->developer()->create())
            ->get('/painel/purchases')
            ->assertOk()
            ->assertSee('LM-ABC12345');
    }

    public function test_the_purchase_detail_shows_breadcrumbs(): void
    {
        $purchase = Purchase::factory()->create(['reference_code' => 'LM-DETALHE']);

        $this->actingAs(User::factory()->admin()->create())
            ->get('/painel/purchases/'.$purchase->id)
            ->assertOk()
            ->assertSeeInOrder(['Compras', 'LM-DETALHE']);
    }

    public function test_the_purchases_list_has_no_breadcrumbs(): void
    {
        $this->assertSame([], (new ListPurchases)->getBreadcrumbs());
    }

    public function test_a_reader_cannot_access_the_panel(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/painel/purchases')
            ->assertForbidden();
    }

    public function test_purchases_can_be_searched_and_filtered(): void
    {
        $needle = Purchase::factory()->emValidacao()->create(['reference_code' => 'LM-PROCURADA']);
        $other = Purchase::factory()->create([
            'reference_code' => 'LM-OUTRA',
            'status' => PurchaseStatus::Aprovada,
        ]);

        $this->actingAs(User::factory()->admin()->create());

        Livewire::test(ListPurchases::class)
            ->set('activeTab', 'todas')
            ->searchTable('LM-PROCURADA')
            ->assertCanSeeTableRecords([$needle])
            ->assertCanNotSeeTableRecords([$other]);

        Livewire::test(ListPurchases::class)
            ->set('activeTab', 'todas')
            ->filterTable('status', PurchaseStatus::Aprovada->value)
            ->assertCanSeeTableRecords([$other])
            ->assertCanNotSeeTableRecords([$needle]);

        Livewire::test(ListPurchases::class)
            ->assertCanSeeTableRecords([$needle])
            ->assertCanNotSeeTableRecords([$other]);

        Livewire::test(ListPurchases::class)
            ->set('activeTab', 'aprovadas')
            ->assertCanSeeTableRecords([$other])
            ->assertCanNotSeeTableRecords([$needle]);
    }

    public function test_an_admin_can_approve_a_purchase(): void
    {
        $reviewer = User::factory()->admin()->create();
        $purchase = Purchase::factory()->emValidacao()->create();

        $this->actingAs($reviewer);

        Livewire::test(ViewPurchase::class, ['record' => $purchase->getRouteKey()])
            ->assertActionVisible('approve')
            ->callAction('approve')
            ->assertHasNoActionErrors();

        $purchase->refresh();

        $this->assertSame(PurchaseStatus::Aprovada, $purchase->status);
        $this->assertSame($reviewer->id, $purchase->reviewed_by);
        $this->assertNotNull($purchase->reviewed_at);
        $this->assertNull($purchase->rejection_reason);
    }

    public function test_an_admin_can_reject_a_purchase_with_a_reason(): void
    {
        $reviewer = User::factory()->admin()->create();
        $purchase = Purchase::factory()->emValidacao()->create();

        $this->actingAs($reviewer);

        Livewire::test(ViewPurchase::class, ['record' => $purchase->getRouteKey()])
            ->callAction('reject', ['reason' => 'Comprovativo ilegível.'])
            ->assertHasNoActionErrors();

        $purchase->refresh();

        $this->assertSame(PurchaseStatus::Rejeitada, $purchase->status);
        $this->assertSame('Comprovativo ilegível.', $purchase->rejection_reason);
        $this->assertSame($reviewer->id, $purchase->reviewed_by);
        $this->assertNotNull($purchase->reviewed_at);
    }

    public function test_rejecting_without_a_reason_is_rejected(): void
    {
        $purchase = Purchase::factory()->emValidacao()->create();

        $this->actingAs(User::factory()->admin()->create());

        Livewire::test(ViewPurchase::class, ['record' => $purchase->getRouteKey()])
            ->callAction('reject', ['reason' => ''])
            ->assertHasActionErrors(['reason' => 'required']);

        $this->assertSame(PurchaseStatus::EmValidacao, $purchase->fresh()->status);
    }

    public function test_review_actions_are_hidden_for_invalid_transitions(): void
    {
        $purchase = Purchase::factory()->approved()->create();

        $this->actingAs(User::factory()->admin()->create());

        Livewire::test(ViewPurchase::class, ['record' => $purchase->getRouteKey()])
            ->assertActionHidden('approve')
            ->assertActionHidden('reject');

        $this->assertSame(PurchaseStatus::Aprovada, $purchase->fresh()->status);
    }

    public function test_the_review_page_shows_proofs_without_exposing_private_paths(): void
    {
        $purchase = Purchase::factory()->emValidacao()->create();
        $proof = PaymentProof::factory()->for($purchase)->create([
            'file_path' => 'purchases/'.$purchase->id.'/segredo.pdf',
        ]);
        Storage::disk(PaymentProof::DISK)->put($proof->file_path, 'conteudo');

        $this->actingAs(User::factory()->admin()->create());

        Livewire::test(ViewPurchase::class, ['record' => $purchase->getRouteKey()])
            ->assertSee('Abrir comprovativo')
            ->assertDontSee('purchases/'.$purchase->id.'/segredo.pdf');
    }

    public function test_the_review_page_lists_previous_proofs_below_the_latest(): void
    {
        $purchase = Purchase::factory()->emValidacao()->create();
        $old = PaymentProof::factory()->for($purchase)->create([
            'file_path' => 'purchases/'.$purchase->id.'/antigo.pdf',
            'created_at' => now()->subDay(),
        ]);
        $latest = PaymentProof::factory()->for($purchase)->create([
            'file_path' => 'purchases/'.$purchase->id.'/recente.pdf',
            'created_at' => now(),
        ]);

        $this->actingAs(User::factory()->admin()->create());

        Livewire::test(ViewPurchase::class, ['record' => $purchase->getRouteKey()])
            ->assertSee('Abrir comprovativo')
            ->assertSee('Comprovativos anteriores')
            ->assertSee(route('purchases.proof', [$purchase->id, $latest->id]), false)
            ->assertSee(route('purchases.proof', [$purchase->id, $old->id]), false);
    }

    public function test_the_review_page_shows_the_coupon_and_discount_without_the_code(): void
    {
        $coupon = Coupon::factory()->available()->create(['percentage' => 25]);
        $purchase = Purchase::factory()
            ->emValidacao()
            ->for($coupon->user, 'user')
            ->for($coupon->ebook, 'ebook')
            ->create([
                'coupon_id' => $coupon->id,
                'original_price_kz' => 8000,
                'discount_kz' => 2000,
                'final_price_kz' => 6000,
            ]);

        $coupon->forceFill([
            'status' => CouponStatus::Reservado,
            'purchase_id' => $purchase->id,
            'reserved_at' => now(),
        ])->save();

        $this->actingAs(User::factory()->admin()->create());

        Livewire::test(ViewPurchase::class, ['record' => $purchase->getRouteKey()])
            ->assertSee('Cupão aplicado')
            ->assertSee('25%')
            ->assertSee('2.000 Kz')
            ->assertDontSee($coupon->code);
    }

    public function test_the_review_page_shows_a_released_coupon_as_released(): void
    {
        $coupon = Coupon::factory()->available()->create(['percentage' => 25]);
        $purchase = Purchase::factory()
            ->rejected()
            ->for($coupon->user, 'user')
            ->for($coupon->ebook, 'ebook')
            ->create([
                'coupon_id' => $coupon->id,
                'original_price_kz' => 8000,
                'discount_kz' => 2000,
                'final_price_kz' => 6000,
            ]);

        $this->actingAs(User::factory()->admin()->create());

        Livewire::test(ViewPurchase::class, ['record' => $purchase->getRouteKey()])
            ->assertSee('25% (libertado)');
    }
}
