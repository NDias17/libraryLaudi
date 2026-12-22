<?php

namespace Tests\Feature\Purchases;

use App\Enums\PurchaseStatus;
use App\Models\Ebook;
use App\Models\EbookPage;
use App\Models\Purchase;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ApprovedPurchaseAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake(Ebook::CONTENT_DISK);
    }

    private function ebookWithPage(int $previewPages): Ebook
    {
        $ebook = Ebook::factory()->published()->create([
            'preview_pages' => $previewPages,
            'page_count' => 1,
        ]);
        $page = EbookPage::factory()->for($ebook)->number(1)->create();
        Storage::disk(Ebook::CONTENT_DISK)->put($page->file_path, '%PDF-1.4 pagina');

        return $ebook;
    }

    public function test_an_approved_purchase_unlocks_the_paid_page(): void
    {
        $ebook = $this->ebookWithPage(0);
        $reader = User::factory()->create();
        Purchase::factory()->for($reader, 'user')->for($ebook)->approved()->create();

        $this->actingAs($reader)
            ->get(route('leitor.pagina', [$ebook, 1]))
            ->assertOk();
    }

    public function test_a_pending_purchase_does_not_unlock_the_paid_page(): void
    {
        $ebook = $this->ebookWithPage(0);
        $reader = User::factory()->create();
        Purchase::factory()->for($reader, 'user')->for($ebook)->emValidacao()->create();

        $this->actingAs($reader)
            ->get(route('leitor.pagina', [$ebook, 1]))
            ->assertForbidden();
    }

    public function test_another_readers_approved_purchase_does_not_unlock_the_page(): void
    {
        $ebook = $this->ebookWithPage(0);
        Purchase::factory()
            ->for($ebook, 'ebook')
            ->for(User::factory(), 'user')
            ->approved()
            ->create();

        $this->actingAs(User::factory()->create())
            ->get(route('leitor.pagina', [$ebook, 1]))
            ->assertForbidden();
    }

    public function test_preview_pages_are_still_available(): void
    {
        $ebook = $this->ebookWithPage(1);

        $this->get(route('leitor.pagina', [$ebook, 1]))->assertOk();
    }

    public function test_a_rejected_purchase_does_not_unlock_the_page(): void
    {
        $ebook = $this->ebookWithPage(0);
        $reader = User::factory()->create();
        Purchase::factory()->for($reader, 'user')->for($ebook)->create([
            'status' => PurchaseStatus::Rejeitada,
        ]);

        $this->actingAs($reader)
            ->get(route('leitor.pagina', [$ebook, 1]))
            ->assertForbidden();
    }
}
