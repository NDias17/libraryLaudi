<?php

namespace Tests\Feature\Purchases;

use App\Enums\PurchaseStatus;
use App\Models\Ebook;
use App\Models\EbookPage;
use App\Models\PaymentProof;
use App\Models\Purchase;
use App\Models\SiteContent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PurchaseFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake(PaymentProof::DISK);
    }

    public function test_a_guest_is_redirected_to_login_when_trying_to_buy(): void
    {
        $ebook = Ebook::factory()->published()->create();

        $this->post(route('purchases.store', $ebook))
            ->assertRedirect(route('login'));
    }

    public function test_the_book_page_points_guests_to_login_and_readers_to_checkout(): void
    {
        $ebook = Ebook::factory()->published()->create([
            'slug' => 'livro-para-comprar',
        ]);

        $this->get(route('biblioteca.show', $ebook))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('purchase_cta.state', 'guest')
                ->where('purchase_cta.method', 'get')
                ->where('purchase_cta.url', route('login', [
                    'redirect' => route('biblioteca.show', $ebook, false),
                ]))
            );

        $this->actingAs(User::factory()->create())
            ->get(route('biblioteca.show', $ebook))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('purchase_cta.state', 'buy')
                ->where('purchase_cta.method', 'post')
                ->where('purchase_cta.url', route('purchases.store', $ebook))
            );
    }

    public function test_a_reader_can_create_a_purchase_and_see_the_checkout(): void
    {
        $ebook = Ebook::factory()->published()->create([
            'title' => 'Livro para Comprar',
            'price_kz' => 4500,
        ]);
        $reader = User::factory()->create();

        $response = $this->actingAs($reader)
            ->post(route('purchases.store', $ebook));

        $purchase = Purchase::query()->firstOrFail();

        $response->assertRedirect(route('purchases.show', $purchase));

        $this->assertSame($reader->id, $purchase->user_id);
        $this->assertSame($ebook->id, $purchase->ebook_id);
        $this->assertSame(PurchaseStatus::AguardaComprovativo, $purchase->status);
        $this->assertSame(4500, $purchase->original_price_kz);
        $this->assertSame(4500, $purchase->final_price_kz);

        $this->get(route('purchases.show', $purchase))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Purchases/Show')
                ->where('purchase.reference_code', $purchase->reference_code)
                ->where('purchase.status', PurchaseStatus::AguardaComprovativo->value)
                ->where('purchase.can_submit_proof', true)
                ->where('ebook.title', $ebook->title)
                ->where('proof', null)
                ->missing('purchase.original_path')
                ->missing('ebook.original_path')
                ->missing('ebook.file_path')
            );
    }

    public function test_purchase_page_exposes_the_correct_actions_for_every_status(): void
    {
        foreach (PurchaseStatus::cases() as $status) {
            $purchase = Purchase::factory()->create(['status' => $status]);

            $this->actingAs($purchase->user)
                ->get(route('purchases.show', $purchase))
                ->assertOk()
                ->assertInertia(fn (Assert $page) => $page
                    ->component('Purchases/Show')
                    ->where('purchase.status', $status->value)
                    ->where('purchase.status_label', $status->label())
                    ->where(
                        'purchase.can_submit_proof',
                        $status->canSubmitProof(),
                    )
                    ->where(
                        'purchase.is_approved',
                        $status === PurchaseStatus::Aprovada,
                    )
                    ->where(
                        'cancel_url',
                        $status->canBeCancelled()
                            ? route('purchases.cancel', $purchase)
                            : null,
                    )
                    ->where(
                        'reader_url',
                        $status === PurchaseStatus::Aprovada
                            ? route('leitor.show', [$purchase->ebook, 1])
                            : null,
                    )
                );
        }
    }

    public function test_the_purchase_page_exposes_the_price_validation_setting(): void
    {
        $purchase = Purchase::factory()->create();

        $this->actingAs($purchase->user)
            ->get(route('purchases.show', $purchase))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('prices_validated', false)
                ->where('price_note', 'Preço a confirmar'),
            );

        $admin = User::factory()->admin()->create();
        SiteContent::put('landing.books.prices_validated', true, $admin);
        SiteContent::put('landing.books.price_note', 'Preço sob consulta', $admin);

        $this->actingAs($purchase->user)
            ->get(route('purchases.show', $purchase))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('prices_validated', true)
                ->where('price_note', 'Preço sob consulta'),
            );
    }

    public function test_a_second_purchase_attempt_returns_the_existing_purchase(): void
    {
        $ebook = Ebook::factory()->published()->create();
        $reader = User::factory()->create();

        $this->actingAs($reader)
            ->post(route('purchases.store', $ebook));

        $purchase = Purchase::query()->firstOrFail();

        $this->actingAs($reader)
            ->post(route('purchases.store', $ebook))
            ->assertRedirect(route('purchases.show', $purchase));

        $this->assertDatabaseCount('purchases', 1);
    }

    public function test_an_approved_purchase_shows_read_and_unlocks_the_reader(): void
    {
        $ebook = $this->ebookWithPages();
        $reader = User::factory()->create();
        Purchase::factory()
            ->approved()
            ->for($reader, 'user')
            ->for($ebook, 'ebook')
            ->create();

        $this->actingAs($reader)
            ->get(route('biblioteca.show', $ebook))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('purchase_cta.state', 'approved')
                ->where('purchase_cta.label', 'Ler Ebook')
                ->where('purchase_cta.url', route('leitor.show', $ebook))
            );

        $this->actingAs($reader)
            ->get(route('leitor.show', [$ebook, 3]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('canRead', true)
                ->where('maxAccessiblePage', 3)
                ->where('pageUrl', route('leitor.pagina', [$ebook, 3]))
            );
    }

    public function test_an_active_purchase_shows_the_status_link(): void
    {
        $ebook = Ebook::factory()->published()->create();
        $reader = User::factory()->create();
        $purchase = Purchase::factory()
            ->emValidacao()
            ->for($reader, 'user')
            ->for($ebook, 'ebook')
            ->create();

        $this->actingAs($reader)
            ->get(route('biblioteca.show', $ebook))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('purchase_cta.state', PurchaseStatus::EmValidacao->value)
                ->where('purchase_cta.url', route('purchases.show', $purchase))
            );
    }

    public function test_a_rejected_purchase_shows_the_reason_and_accepts_a_new_proof(): void
    {
        $purchase = Purchase::factory()->rejected()->create();
        $reader = $purchase->user;
        $purchase->forceFill(['rejection_reason' => 'O comprovativo está ilegível.'])->save();

        $this->actingAs($reader)
            ->get(route('purchases.show', $purchase))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('purchase.rejection_reason', 'O comprovativo está ilegível.')
                ->where('purchase.can_submit_proof', true)
            );

        $this->actingAs($reader)
            ->post(route('purchases.proofs.store', $purchase), [
                'proof' => $this->pdfProof(),
            ])
            ->assertRedirect(route('purchases.show', $purchase))
            ->assertSessionHas('success');

        $purchase->refresh();

        $this->assertSame(PurchaseStatus::EmValidacao, $purchase->status);
        $this->assertNull($purchase->rejection_reason);
        $this->assertSame(1, $purchase->proofs()->count());
    }

    public function test_a_valid_proof_is_stored_privately_and_not_exposed(): void
    {
        $purchase = Purchase::factory()->create();
        $reader = $purchase->user;

        $this->actingAs($reader)
            ->post(route('purchases.proofs.store', $purchase), [
                'proof' => $this->pdfProof(),
            ])
            ->assertRedirect(route('purchases.show', $purchase));

        $proof = $purchase->proofs()->firstOrFail();

        Storage::disk(PaymentProof::DISK)->assertExists($proof->file_path);

        $this->actingAs($reader)
            ->get(route('purchases.show', $purchase))
            ->assertOk()
            ->assertDontSee($proof->file_path)
            ->assertInertia(fn (Assert $page) => $page
                ->where('purchase.status', PurchaseStatus::EmValidacao->value)
                ->where('purchase.can_submit_proof', false)
                ->where('proof.url', route('purchases.proof', [$purchase, $proof]))
                ->missing('proof.file_path')
            );
    }

    public function test_one_reader_cannot_view_or_upload_to_another_purchase(): void
    {
        $purchase = Purchase::factory()->create();
        $other = User::factory()->create();

        $this->actingAs($other)
            ->get(route('purchases.show', $purchase))
            ->assertForbidden();

        $this->actingAs($other)
            ->post(route('purchases.proofs.store', $purchase), [
                'proof' => $this->pdfProof(),
            ])
            ->assertForbidden();
    }

    public function test_login_returns_to_the_book_after_the_guest_is_redirected(): void
    {
        $ebook = Ebook::factory()->published()->create();
        $reader = User::factory()->create();
        $redirect = route('biblioteca.show', $ebook, false);

        $this->get(route('login', ['redirect' => $redirect]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Auth/Login')
                ->where('redirect', $redirect)
            );

        $this->post(route('login'), [
            'email' => $reader->email,
            'password' => 'password',
            'redirect' => $redirect,
        ])->assertRedirect($redirect);
    }

    public function test_registration_returns_to_the_book(): void
    {
        $ebook = Ebook::factory()->published()->create();
        $redirect = route('biblioteca.show', $ebook, false);

        $this->post(route('register'), [
            'name' => 'Nova Leitora',
            'email' => 'nova@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'redirect' => $redirect,
        ])->assertRedirect($redirect);
    }

    public function test_an_external_redirect_is_ignored(): void
    {
        $reader = User::factory()->create();

        $this->post(route('login'), [
            'email' => $reader->email,
            'password' => 'password',
            'redirect' => 'https://example.com/phishing',
        ])->assertRedirect('/dashboard');
    }

    public function test_payment_details_come_from_configuration(): void
    {
        config([
            'purchases.payment.instructions' => 'Pagamento por transferência.',
            'purchases.payment.phone' => '+244 900 000 000',
            'purchases.payment.iban' => 'AO06 0000 0000 0000 0000 0000 0',
            'purchases.payment.bank_name' => 'Banco de demonstração',
            'purchases.payment.account_name' => 'Laudi Maison',
            'purchases.payment.support_hours' => 'Seg–Sáb, 08h–21h',
            'purchases.payment.whatsapp' => '+244 900 000 000',
        ]);

        $purchase = Purchase::factory()->create();

        $this->actingAs($purchase->user)
            ->get(route('purchases.show', $purchase))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('payment.instructions', 'Pagamento por transferência.')
                ->where('payment.phone', '+244 900 000 000')
                ->where('payment.iban', 'AO06 0000 0000 0000 0000 0000 0')
                ->where('payment.bank_name', 'Banco de demonstração')
                ->where('payment.account_name', 'Laudi Maison')
                ->where('payment.support_hours', 'Seg–Sáb, 08h–21h')
                ->where('payment.whatsapp_url', 'https://wa.me/244900000000')
            );
    }

    private function ebookWithPages(int $count = 3, int $previewPages = 1): Ebook
    {
        $ebook = Ebook::factory()->published()->create([
            'page_count' => $count,
            'preview_pages' => $previewPages,
        ]);

        for ($number = 1; $number <= $count; $number++) {
            EbookPage::factory()->for($ebook)->number($number)->create();
        }

        return $ebook;
    }

    private function pdfProof(): UploadedFile
    {
        return new UploadedFile(
            base_path('tests/Fixtures/pdf/texto-simples.pdf'),
            'comprovativo.pdf',
            'application/pdf',
            null,
            true,
        );
    }
}
