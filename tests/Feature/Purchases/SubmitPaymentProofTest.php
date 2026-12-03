<?php

namespace Tests\Feature\Purchases;

use App\Contracts\PurchaseReviewNotifier;
use App\Enums\PurchaseStatus;
use App\Exceptions\Purchases\PurchaseException;
use App\Models\PaymentProof;
use App\Models\Purchase;
use App\Models\User;
use App\Services\Purchases\SubmitPaymentProof;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class SubmitPaymentProofTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake(PaymentProof::DISK);
    }

    public function test_a_pdf_proof_is_stored_privately_and_moves_the_purchase_to_validation(): void
    {
        $purchase = Purchase::factory()->create();

        $proof = app(SubmitPaymentProof::class)->handle($purchase, $this->pdfProof());

        $this->assertTrue($proof->purchase->is($purchase));
        $this->assertSame('application/pdf', $proof->mime_type);
        $this->assertGreaterThan(0, $proof->size_bytes);
        $this->assertStringStartsWith('purchases/'.$purchase->id.'/', $proof->file_path);
        Storage::disk(PaymentProof::DISK)->assertExists($proof->file_path);
        $this->assertSame(PurchaseStatus::EmValidacao, $purchase->fresh()->status);
    }

    public function test_reviewers_are_notified_when_a_proof_is_submitted(): void
    {
        $admin = User::factory()->admin()->create();
        $developer = User::factory()->developer()->create();
        $reader = User::factory()->create();

        app(SubmitPaymentProof::class)->handle(
            Purchase::factory()->for($reader, 'user')->create(),
            $this->pdfProof(),
        );

        $this->assertDatabaseCount('notifications', 2);
        $this->assertDatabaseHas('notifications', [
            'notifiable_type' => User::class,
            'notifiable_id' => $admin->id,
        ]);
        $this->assertDatabaseHas('notifications', [
            'notifiable_type' => User::class,
            'notifiable_id' => $developer->id,
        ]);
        $this->assertDatabaseMissing('notifications', [
            'notifiable_type' => User::class,
            'notifiable_id' => $reader->id,
        ]);
    }

    public function test_a_notification_failure_does_not_reject_the_proof(): void
    {
        // Garante que o caminho de envio seria chamado: existe um revisor e o
        // notificador é substituído por um duplo que falha.
        User::factory()->admin()->create();

        $this->mock(PurchaseReviewNotifier::class)
            ->shouldReceive('notify')
            ->once()
            ->andThrow(new RuntimeException('Falha ao notificar.'));

        $purchase = Purchase::factory()->create();

        $proof = app(SubmitPaymentProof::class)->handle($purchase, $this->pdfProof());

        $this->assertSame(PurchaseStatus::EmValidacao, $purchase->fresh()->status);
        Storage::disk(PaymentProof::DISK)->assertExists($proof->file_path);
    }

    public function test_jpg_and_png_proofs_are_accepted(): void
    {
        $jpgPurchase = Purchase::factory()->create();
        $pngPurchase = Purchase::factory()->create();

        $jpg = app(SubmitPaymentProof::class)->handle(
            $jpgPurchase,
            UploadedFile::fake()->image('comprovativo.jpg', 20, 20),
        );
        $png = app(SubmitPaymentProof::class)->handle(
            $pngPurchase,
            UploadedFile::fake()->image('comprovativo.png', 20, 20),
        );

        $this->assertSame('image/jpeg', $jpg->mime_type);
        $this->assertSame('image/png', $png->mime_type);
        Storage::disk(PaymentProof::DISK)->assertExists($jpg->file_path);
        Storage::disk(PaymentProof::DISK)->assertExists($png->file_path);
    }

    public function test_a_proof_with_a_fake_extension_but_wrong_content_is_rejected(): void
    {
        $purchase = Purchase::factory()->create();
        $path = tempnam(sys_get_temp_dir(), 'proof').'.pdf';
        file_put_contents($path, 'isto não é um PDF');

        try {
            $file = new UploadedFile($path, 'comprovativo.pdf', 'application/pdf', null, true);

            try {
                app(SubmitPaymentProof::class)->handle($purchase, $file);
                $this->fail('O comprovativo com conteúdo inválido devia ter sido rejeitado.');
            } catch (PurchaseException) {
                // Esperado.
            }
        } finally {
            @unlink($path);
        }

        $this->assertDatabaseCount('payment_proofs', 0);
        $this->assertSame(PurchaseStatus::AguardaComprovativo, $purchase->fresh()->status);
    }

    public function test_a_proof_larger_than_the_configured_limit_is_rejected(): void
    {
        config()->set('purchases.proof_max_kb', 1);

        $purchase = Purchase::factory()->create();
        $file = new UploadedFile(
            base_path('tests/Fixtures/pdf/paginas-mistas.pdf'),
            'comprovativo.pdf',
            'application/pdf',
            null,
            true,
        );

        $this->expectException(PurchaseException::class);

        app(SubmitPaymentProof::class)->handle($purchase, $file);
    }

    public function test_a_purchase_that_is_not_awaiting_a_proof_is_rejected(): void
    {
        $purchase = Purchase::factory()->approved()->create();

        $this->expectException(PurchaseException::class);

        app(SubmitPaymentProof::class)->handle($purchase, $this->pdfProof());
    }

    public function test_a_rejected_purchase_accepts_a_new_proof_and_keeps_the_old_one(): void
    {
        $purchase = Purchase::factory()->rejected()->create();
        $oldProof = PaymentProof::factory()->for($purchase)->create(['file_path' => 'purchases/old.pdf']);
        Storage::disk(PaymentProof::DISK)->put('purchases/old.pdf', 'antigo');

        $newProof = app(SubmitPaymentProof::class)->handle($purchase, $this->pdfProof());

        $purchase->refresh();

        $this->assertSame(PurchaseStatus::EmValidacao, $purchase->status);
        $this->assertNull($purchase->rejection_reason);
        $this->assertNotSame($oldProof->id, $newProof->id);
        $this->assertSame(2, $purchase->proofs()->count());
        Storage::disk(PaymentProof::DISK)->assertExists($oldProof->file_path);
        Storage::disk(PaymentProof::DISK)->assertExists($newProof->file_path);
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
