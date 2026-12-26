<?php

namespace Tests\Feature\Purchases;

use App\Models\Ebook;
use App\Models\EbookPage;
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
        $response->assertSee('Não tens acesso a esta página');
        $response->assertSee('Entra com outra conta ou volta ao início.');
        $response->assertSee('Ir para o início');
        $response->assertSee('Laudi Maison');
        $response->assertDontSee('Acesso não autorizado');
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
        $response->assertSee('Não tens acesso a esta página');
        $response->assertSee('Laudi Maison');
        $response->assertDontSee('This action is unauthorized.');
    }

    public function test_a_reader_without_panel_access_sees_the_neutral_403_state(): void
    {
        $response = $this->actingAs(User::factory()->create())
            ->get('/painel');

        $response->assertForbidden();
        $response->assertSee('Não tens acesso a esta página');
        $response->assertSee('Entra com outra conta ou volta ao início.');
        $response->assertSee('Ir para o início');
        $response->assertDontSee('Acesso não autorizado');
    }

    public function test_a_guest_outside_the_sample_sees_the_contextual_book_403_state(): void
    {
        $ebook = Ebook::factory()->published()->create([
            'slug' => 'livro-com-degustacao',
            'preview_pages' => 2,
        ]);
        EbookPage::factory()->for($ebook)->number(3)->create();

        $response = $this->get(route('leitor.pagina', [$ebook, 3]));

        $response->assertForbidden();
        $response->assertSee('Ainda não tens este livro');
        $response->assertSee('Podes ler a degustação ou comprar o livro.');
        $response->assertSee('Comprar');
        $response->assertSee('Ler degustação');
        $response->assertSee(route('biblioteca.show', $ebook), false);
        $response->assertSee(route('leitor.show', [$ebook, 1]), false);
    }

    public function test_a_book_without_preview_does_not_offer_the_sample_action(): void
    {
        $ebook = Ebook::factory()->published()->create([
            'slug' => 'livro-sem-degustacao',
            'preview_pages' => 0,
        ]);
        EbookPage::factory()->for($ebook)->number(1)->create();

        $response = $this->get(route('leitor.pagina', [$ebook, 1]));

        $response->assertForbidden();
        $response->assertSee('Ainda não tens este livro');
        $response->assertSee('Podes comprar o livro.');
        $response->assertSee('Comprar');
        $response->assertDontSee('Ler degustação');
        $response->assertDontSee(route('leitor.show', [$ebook, 1]), false);
    }

    public function test_a_missing_purchase_shows_a_branded_portuguese_404(): void
    {
        $response = $this->actingAs(User::factory()->create())
            ->get(route('purchases.show', 999999));

        $response->assertNotFound();
        $response->assertSee('Não encontrámos esta página');
        $response->assertSee('A ligação pode estar errada ou a página já não existe.');
        $response->assertSee('Explorar biblioteca');
        $response->assertSee('Ir para o início');
        $response->assertSee('Laudi Maison');
    }
}
