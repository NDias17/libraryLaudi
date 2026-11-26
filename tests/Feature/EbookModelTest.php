<?php

namespace Tests\Feature;

use App\Enums\EbookStatus;
use App\Models\Ebook;
use App\Models\EbookPage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class EbookModelTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_ebooks_start_as_drafts(): void
    {
        $ebook = Ebook::factory()->create();

        $this->assertSame(EbookStatus::Rascunho, $ebook->status);
        $this->assertNull($ebook->published_at);
        $this->assertFalse($ebook->isPublished());
    }

    public function test_an_ebook_can_be_marked_as_published(): void
    {
        $ebook = Ebook::factory()->published()->create();

        $this->assertTrue($ebook->isPublished());
        $this->assertNotNull($ebook->published_at);
        $this->assertSame(1, Ebook::query()->published()->count());
    }

    public function test_the_route_key_is_the_slug(): void
    {
        $ebook = Ebook::factory()->create(['slug' => 'maquilhagem-de-verao']);

        $this->assertSame('maquilhagem-de-verao', $ebook->getRouteKey());
        $this->assertSame('slug', $ebook->getRouteKeyName());
    }

    public function test_pages_are_returned_in_page_order(): void
    {
        $ebook = Ebook::factory()->create();

        EbookPage::factory()->for($ebook)->create(['number' => 2]);
        EbookPage::factory()->for($ebook)->create(['number' => 1]);

        $this->assertSame([1, 2], $ebook->pages()->pluck('number')->all());
    }

    public function test_deleting_an_ebook_deletes_its_pages(): void
    {
        $ebook = Ebook::factory()->create();
        $page = EbookPage::factory()->for($ebook)->create();

        $ebook->delete();

        $this->assertDatabaseMissing('ebook_pages', ['id' => $page->id]);
    }

    public function test_the_ebooks_disk_is_private(): void
    {
        $disk = config('filesystems.disks.ebooks');

        $this->assertSame('private', $disk['visibility']);
        $this->assertFalse($disk['serve']);
        $this->assertStringEndsWith('storage/app/private/ebooks', $disk['root']);
    }

    public function test_original_and_page_files_are_stored_on_the_private_disk(): void
    {
        Storage::fake('ebooks');

        Storage::disk('ebooks')->put('originals/sample.pdf', '%PDF-1.4');
        Storage::disk('ebooks')->put('pages/1/1.pdf', 'page');

        Storage::disk('ebooks')->assertExists('originals/sample.pdf');
        Storage::disk('ebooks')->assertExists('pages/1/1.pdf');
    }
}
