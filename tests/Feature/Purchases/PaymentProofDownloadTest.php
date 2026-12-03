<?php

namespace Tests\Feature\Purchases;

use App\Models\PaymentProof;
use App\Models\Purchase;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PaymentProofDownloadTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake(PaymentProof::DISK);
    }

    public function test_the_owner_can_download_their_proof(): void
    {
        $owner = User::factory()->create();
        $purchase = Purchase::factory()->for($owner, 'user')->create();
        $proof = PaymentProof::factory()->for($purchase)->create([
            'file_path' => 'purchases/'.$purchase->id.'/comprovativo.pdf',
            'mime_type' => 'application/pdf',
        ]);
        Storage::disk(PaymentProof::DISK)->put($proof->file_path, 'conteudo');

        $response = $this->actingAs($owner)
            ->get(route('purchases.proof', [$purchase, $proof]));

        $response->assertOk();
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('Content-Type', 'application/pdf');

        $cacheControl = (string) $response->headers->get('Cache-Control');

        $this->assertStringContainsString('private', $cacheControl);
        $this->assertStringContainsString('no-store', $cacheControl);
    }

    public function test_another_reader_cannot_download_the_proof(): void
    {
        $purchase = Purchase::factory()->create();
        $proof = PaymentProof::factory()->for($purchase)->create(['file_path' => 'purchases/proof.pdf']);
        Storage::disk(PaymentProof::DISK)->put($proof->file_path, 'conteudo');

        $this->actingAs(User::factory()->create())
            ->get(route('purchases.proof', [$purchase, $proof]))
            ->assertForbidden();
    }

    public function test_admin_can_download_the_proof(): void
    {
        $purchase = Purchase::factory()->create();
        $proof = PaymentProof::factory()->for($purchase)->create(['file_path' => 'purchases/proof.pdf']);
        Storage::disk(PaymentProof::DISK)->put($proof->file_path, 'conteudo');

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('purchases.proof', [$purchase, $proof]))
            ->assertOk();
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $purchase = Purchase::factory()->create();
        $proof = PaymentProof::factory()->for($purchase)->create(['file_path' => 'purchases/proof.pdf']);

        $this->get(route('purchases.proof', [$purchase, $proof]))
            ->assertRedirect(route('login'));
    }

    public function test_a_proof_from_another_purchase_is_not_found(): void
    {
        $owner = User::factory()->create();
        $purchase = Purchase::factory()->for($owner, 'user')->create();
        $otherPurchase = Purchase::factory()->for($owner, 'user')->create();
        $otherProof = PaymentProof::factory()->for($otherPurchase)->create(['file_path' => 'purchases/other.pdf']);

        $this->actingAs($owner)
            ->get(route('purchases.proof', [$purchase, $otherProof]))
            ->assertNotFound();
    }

    public function test_a_missing_proof_file_is_not_found(): void
    {
        $owner = User::factory()->create();
        $purchase = Purchase::factory()->for($owner, 'user')->create();
        $proof = PaymentProof::factory()->for($purchase)->create(['file_path' => 'purchases/missing.pdf']);

        $this->actingAs($owner)
            ->get(route('purchases.proof', [$purchase, $proof]))
            ->assertNotFound();
    }
}
