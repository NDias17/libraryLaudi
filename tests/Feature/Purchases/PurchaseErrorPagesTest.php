<?php

namespace Tests\Feature\Purchases;

use App\Models\PaymentProof;
use App\Models\Purchase;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PurchaseErrorPagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake(PaymentProof::DISK);
    }

    public function test_a_reader_sees_a_branded_portuguese_403_for_another_readers_purchase(): void
    {
        $purchase = Purchase::factory()->create();

        $response = $this->actingAs(User::factory()->create())
            ->get(route('purchases.show', $purchase));

        $response->assertForbidden();
        $response->assertSee('Acesso não autorizado');
        $response->assertSee('Laudi Maison');
        $response->assertSee('Voltar à biblioteca');
        $response->assertSee('Não tens acesso a esta área.');
        $response->assertDontSee('Não tem acesso a esta compra ou comprovativo.');
        $response->assertDontSee('This action is unauthorized.');
    }

    public function test_a_reader_sees_a_branded_portuguese_403_for_another_readers_proof(): void
    {
        $purchase = Purchase::factory()->create();
        $proof = PaymentProof::factory()->for($purchase)->create([
            'file_path' => 'purchases/'.$purchase->id.'/comprovativo.pdf',
        ]);
        Storage::disk(PaymentProof::DISK)->put($proof->file_path, 'conteudo');

        $response = $this->actingAs(User::factory()->create())
            ->get(route('purchases.proof', [$purchase, $proof]));

        $response->assertForbidden();
        $response->assertSee('Acesso não autorizado');
        $response->assertSee('Laudi Maison');
        $response->assertSee('Voltar à biblioteca');
        $response->assertDontSee('This action is unauthorized.');
    }

    public function test_a_missing_purchase_shows_a_branded_portuguese_404(): void
    {
        $response = $this->actingAs(User::factory()->create())
            ->get(route('purchases.show', 999999));

        $response->assertNotFound();
        $response->assertSee('Página não encontrada');
        $response->assertSee('Laudi Maison');
        $response->assertSee('Voltar à biblioteca');
    }
}
