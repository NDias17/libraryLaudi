<?php

namespace Tests\Feature;

use App\Enums\PurchaseStatus;
use App\Models\Ebook;
use App\Models\PaymentProof;
use App\Models\Purchase;
use App\Models\User;
use DomainException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PurchaseModelTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_purchase_starts_waiting_for_a_proof(): void
    {
        $purchase = Purchase::factory()->create();

        $this->assertSame(PurchaseStatus::AguardaComprovativo, $purchase->status);
        $this->assertTrue($purchase->isActive());
        $this->assertFalse($purchase->isApproved());
        $this->assertSame(0, $purchase->discount_kz);
        $this->assertIsInt($purchase->original_price_kz);
        $this->assertIsInt($purchase->final_price_kz);
    }

    public function test_prices_are_cast_to_integers(): void
    {
        $purchase = Purchase::factory()->create([
            'original_price_kz' => 5000,
            'discount_kz' => 500,
            'final_price_kz' => 4500,
        ]);

        $this->assertSame(5000, $purchase->original_price_kz);
        $this->assertSame(500, $purchase->discount_kz);
        $this->assertSame(4500, $purchase->final_price_kz);
    }

    public function test_a_purchase_belongs_to_a_user_and_an_ebook(): void
    {
        $user = User::factory()->create();
        $ebook = Ebook::factory()->published()->create();

        $purchase = Purchase::factory()
            ->for($user, 'user')
            ->for($ebook, 'ebook')
            ->create();

        $this->assertTrue($purchase->user->is($user));
        $this->assertTrue($purchase->ebook->is($ebook));
        $this->assertSame(1, $user->purchases()->count());
        $this->assertSame(1, $ebook->purchases()->count());
    }

    public function test_a_purchase_can_have_multiple_proofs(): void
    {
        $purchase = Purchase::factory()->create();

        $first = PaymentProof::factory()->for($purchase)->create();
        $second = PaymentProof::factory()->for($purchase)->create();

        $this->assertCount(2, $purchase->fresh()->proofs);
        $this->assertTrue($first->purchase->is($purchase));
        $this->assertTrue($second->purchase->is($purchase));
        $this->assertSame(PaymentProof::DISK, 'proofs');
    }

    public function test_the_reference_code_is_unique(): void
    {
        Purchase::factory()->create(['reference_code' => 'LM-12345678']);

        $this->expectException(QueryException::class);

        Purchase::factory()->create(['reference_code' => 'LM-12345678']);
    }

    public function test_generated_reference_codes_have_the_expected_format(): void
    {
        $first = Purchase::generateReferenceCode();
        $second = Purchase::generateReferenceCode();

        $this->assertMatchesRegularExpression('/^LM-[A-Z0-9]{8}$/', $first);
        $this->assertMatchesRegularExpression('/^LM-[A-Z0-9]{8}$/', $second);
        $this->assertNotSame($first, $second);
    }

    public function test_submit_proof_moves_the_purchase_to_validation(): void
    {
        $purchase = Purchase::factory()->create();
        $proof = PaymentProof::factory()->for($purchase)->create();

        $purchase->submitProof($proof);
        $purchase->refresh();

        $this->assertSame(PurchaseStatus::EmValidacao, $purchase->status);
    }

    public function test_submit_proof_without_a_persisted_proof_is_rejected(): void
    {
        $purchase = Purchase::factory()->create();

        try {
            $purchase->submitProof();
            $this->fail('A submissão sem comprovativo devia ter falhado.');
        } catch (DomainException) {
            // Esperado.
        }

        $this->assertSame(PurchaseStatus::AguardaComprovativo, $purchase->fresh()->status);
    }

    public function test_submit_proof_rejects_a_proof_from_another_purchase(): void
    {
        $purchase = Purchase::factory()->create();
        $other = Purchase::factory()->create();
        $proof = PaymentProof::factory()->for($other)->create();

        $this->expectException(DomainException::class);

        $purchase->submitProof($proof);
    }

    public function test_submit_proof_rejects_an_unsaved_proof(): void
    {
        $purchase = Purchase::factory()->create();
        $proof = new PaymentProof([
            'purchase_id' => $purchase->id,
            'file_path' => 'purchases/unsaved.pdf',
            'mime_type' => 'application/pdf',
            'size_bytes' => 1024,
        ]);

        $this->expectException(DomainException::class);

        $purchase->submitProof($proof);
    }

    public function test_a_rejected_purchase_can_submit_a_new_proof(): void
    {
        $purchase = Purchase::factory()->rejected()->create();
        $proof = PaymentProof::factory()->for($purchase)->create();

        $purchase->submitProof($proof);
        $purchase->refresh();

        $this->assertSame(PurchaseStatus::EmValidacao, $purchase->status);
        $this->assertNull($purchase->rejection_reason);
        $this->assertNull($purchase->reviewed_by);
        $this->assertNull($purchase->reviewed_at);
    }

    public function test_approve_sets_the_reviewer_and_the_timestamp(): void
    {
        $reviewer = User::factory()->admin()->create();
        $purchase = Purchase::factory()->emValidacao()->create();

        $purchase->approve($reviewer);
        $purchase->refresh();

        $this->assertSame(PurchaseStatus::Aprovada, $purchase->status);
        $this->assertTrue($purchase->reviewedBy->is($reviewer));
        $this->assertNotNull($purchase->reviewed_at);
        $this->assertNull($purchase->rejection_reason);
        $this->assertTrue($purchase->isApproved());
    }

    public function test_reject_requires_and_records_a_reason(): void
    {
        $reviewer = User::factory()->admin()->create();
        $purchase = Purchase::factory()->emValidacao()->create();

        $purchase->reject($reviewer, 'Comprovativo ilegível.');
        $purchase->refresh();

        $this->assertSame(PurchaseStatus::Rejeitada, $purchase->status);
        $this->assertSame('Comprovativo ilegível.', $purchase->rejection_reason);
        $this->assertTrue($purchase->reviewedBy->is($reviewer));
        $this->assertNotNull($purchase->reviewed_at);
    }

    public function test_reject_with_an_empty_reason_is_rejected(): void
    {
        $purchase = Purchase::factory()->emValidacao()->create();

        $this->expectException(DomainException::class);

        $purchase->reject(User::factory()->admin()->create(), '   ');
    }

    public function test_a_purchase_cannot_be_approved_before_a_proof(): void
    {
        $purchase = Purchase::factory()->create();

        $this->expectException(DomainException::class);

        $purchase->approve(User::factory()->admin()->create());
    }

    public function test_a_purchase_cannot_be_rejected_before_a_proof(): void
    {
        $purchase = Purchase::factory()->create();

        $this->expectException(DomainException::class);

        $purchase->reject(User::factory()->admin()->create(), 'Sem comprovativo.');
    }

    public function test_a_final_purchase_cannot_submit_another_proof(): void
    {
        $purchase = Purchase::factory()->approved()->create();

        $this->expectException(DomainException::class);

        $purchase->submitProof();
    }

    public function test_an_approved_purchase_cannot_be_cancelled(): void
    {
        $purchase = Purchase::factory()->approved()->create();

        $this->expectException(DomainException::class);

        $purchase->cancel();
    }

    public function test_a_purchase_can_be_cancelled_while_waiting_or_in_validation(): void
    {
        $waiting = Purchase::factory()->create();
        $validating = Purchase::factory()->emValidacao()->create();

        $waiting->cancel();
        $validating->cancel();

        $this->assertSame(PurchaseStatus::Cancelada, $waiting->fresh()->status);
        $this->assertSame(PurchaseStatus::Cancelada, $validating->fresh()->status);
    }

    public function test_deleting_a_purchase_deletes_its_proofs(): void
    {
        $purchase = Purchase::factory()->create();
        $proof = PaymentProof::factory()->for($purchase)->create();

        $purchase->delete();

        $this->assertDatabaseMissing('payment_proofs', ['id' => $proof->id]);
    }

    public function test_active_and_approved_scopes(): void
    {
        Purchase::factory()->create();
        Purchase::factory()->emValidacao()->create();
        Purchase::factory()->approved()->create();
        Purchase::factory()->cancelled()->create();

        $this->assertSame(2, Purchase::query()->active()->count());
        $this->assertSame(1, Purchase::query()->approved()->count());
    }

    public function test_the_proofs_disk_is_private(): void
    {
        $disk = config('filesystems.disks.proofs');

        $this->assertSame('private', $disk['visibility']);
        $this->assertTrue($disk['throw']);
        $this->assertStringEndsWith('storage/app/private/proofs', str_replace('\\', '/', $disk['root']));
    }
}
