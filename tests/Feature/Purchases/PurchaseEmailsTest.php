<?php

namespace Tests\Feature\Purchases;

use App\Contracts\PurchaseReviewNotifier;
use App\Enums\PurchaseStatus;
use App\Filament\Resources\Purchases\Pages\ViewPurchase;
use App\Models\Ebook;
use App\Models\PaymentProof;
use App\Models\Purchase;
use App\Models\User;
use App\Notifications\Purchases\PurchaseApproved;
use App\Notifications\Purchases\PurchaseCreated;
use App\Notifications\Purchases\PurchaseProofSubmitted;
use App\Notifications\Purchases\PurchaseRejected;
use App\Services\Purchases\CreatePurchase;
use App\Services\Purchases\SubmitPaymentProof;
use Filament\Facades\Filament;
use Illuminate\Contracts\Notifications\Dispatcher;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use RuntimeException;
use Tests\TestCase;

class PurchaseEmailsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake(PaymentProof::DISK);
        Notification::fake();
        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    public function test_the_reader_is_emailed_when_the_purchase_is_created(): void
    {
        $reader = User::factory()->create();
        $ebook = Ebook::factory()->published()->create();

        $purchase = app(CreatePurchase::class)->handle($reader, $ebook);

        Notification::assertSentTo($reader, PurchaseCreated::class, function (PurchaseCreated $notification) use ($purchase, $reader): bool {
            $data = $notification->toMail($reader)->viewData;

            return $notification instanceof ShouldQueue
                && $data['referenceCode'] === $purchase->reference_code
                && str_contains($data['instructions'], (string) config('purchases.payment.instructions'));
        });
    }

    public function test_a_failure_to_queue_the_creation_email_does_not_fail_the_purchase(): void
    {
        $this->mock(Dispatcher::class)
            ->shouldReceive('send')
            ->andThrow(new RuntimeException('Fila indisponível.'));

        $reader = User::factory()->create();
        $ebook = Ebook::factory()->published()->create();

        $purchase = app(CreatePurchase::class)->handle($reader, $ebook);

        $this->assertDatabaseHas('purchases', ['id' => $purchase->id]);
        $this->assertSame(PurchaseStatus::AguardaComprovativo, $purchase->fresh()->status);
    }

    public function test_a_failure_in_the_panel_notifier_does_not_stop_the_review_email(): void
    {
        config()->set('purchases.review_roles', ['admin', 'developer']);

        $admin = User::factory()->admin()->create();
        $purchase = Purchase::factory()->create();

        $this->mock(PurchaseReviewNotifier::class)
            ->shouldReceive('notify')
            ->once()
            ->andThrow(new RuntimeException('Painel indisponível.'));

        app(SubmitPaymentProof::class)->handle($purchase, $this->pdfProof());

        Notification::assertSentTo($admin, PurchaseProofSubmitted::class);
        $this->assertSame(PurchaseStatus::EmValidacao, $purchase->fresh()->status);
    }

    public function test_reviewers_are_emailed_when_a_proof_is_submitted_without_attaching_it(): void
    {
        config()->set('purchases.review_roles', ['admin', 'developer']);

        $admin = User::factory()->admin()->create();
        $developer = User::factory()->developer()->create();
        $reader = User::factory()->create();
        $anotherReader = User::factory()->create();
        $purchase = Purchase::factory()->for($reader, 'user')->create();

        $proof = app(SubmitPaymentProof::class)->handle($purchase, $this->pdfProof());

        Notification::assertSentTo($admin, PurchaseProofSubmitted::class, fn (PurchaseProofSubmitted $n): bool => $n instanceof ShouldQueue);
        Notification::assertSentTo($developer, PurchaseProofSubmitted::class);
        Notification::assertNotSentTo($reader, PurchaseProofSubmitted::class);
        Notification::assertNotSentTo($anotherReader, PurchaseProofSubmitted::class);

        Notification::assertSentTo($admin, PurchaseProofSubmitted::class, function (PurchaseProofSubmitted $notification) use ($admin, $proof): bool {
            $mail = $notification->toMail($admin);

            return ! array_key_exists('file_path', $mail->viewData)
                && ! str_contains(collect($mail->viewData)->implode(' '), $proof->file_path)
                && ! array_key_exists('file_path', $notification->toArray($admin));
        });
    }

    public function test_the_reader_is_emailed_when_the_purchase_is_approved(): void
    {
        $reader = User::factory()->create();
        $anotherReader = User::factory()->create();
        $purchase = Purchase::factory()->for($reader, 'user')->emValidacao()->create();

        $this->actingAs(User::factory()->admin()->create());

        Livewire::test(ViewPurchase::class, ['record' => $purchase->getRouteKey()])
            ->callAction('approve')
            ->assertHasNoActionErrors();

        Notification::assertSentTo($reader, PurchaseApproved::class, function (PurchaseApproved $notification) use ($purchase, $reader): bool {
            return $notification instanceof ShouldQueue
                && $notification->toMail($reader)->viewData['referenceCode'] === $purchase->reference_code;
        });
        Notification::assertNotSentTo($anotherReader, PurchaseApproved::class);
        $this->assertSame(PurchaseStatus::Aprovada, $purchase->fresh()->status);
    }

    public function test_the_reader_is_emailed_with_the_reason_when_the_purchase_is_rejected(): void
    {
        $reader = User::factory()->create();
        $anotherReader = User::factory()->create();
        $purchase = Purchase::factory()->for($reader, 'user')->emValidacao()->create();

        $this->actingAs(User::factory()->admin()->create());

        Livewire::test(ViewPurchase::class, ['record' => $purchase->getRouteKey()])
            ->callAction('reject', ['reason' => 'Comprovativo ilegível.'])
            ->assertHasNoActionErrors();

        Notification::assertSentTo($reader, PurchaseRejected::class, function (PurchaseRejected $notification) use ($reader): bool {
            $mail = $notification->toMail($reader);

            return $notification instanceof ShouldQueue
                && $mail->viewData['reason'] === 'Comprovativo ilegível.';
        });
        Notification::assertNotSentTo($anotherReader, PurchaseRejected::class);
    }

    public function test_resubmitting_a_rejected_purchase_does_not_send_another_creation_email(): void
    {
        $reader = User::factory()->create();
        $ebook = Ebook::factory()->published()->create();
        $rejected = Purchase::factory()
            ->for($reader, 'user')
            ->for($ebook)
            ->create(['status' => PurchaseStatus::Rejeitada]);

        $purchase = app(CreatePurchase::class)->handle($reader, $ebook);

        $this->assertTrue($purchase->is($rejected));
        Notification::assertNothingSent();
    }

    private function pdfProof(): UploadedFile
    {
        return UploadedFile::fake()->create('comprovativo.pdf', 32, 'application/pdf');
    }
}
