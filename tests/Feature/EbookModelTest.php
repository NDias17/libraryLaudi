<?php

namespace Tests\Feature;

use App\Enums\EbookStatus;
use App\Models\Ebook;
use App\Models\EbookPage;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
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

    public function test_an_ebook_can_be_published_through_the_domain_method(): void
    {
        $ebook = Ebook::factory()->create();

        $ebook->publish();

        $ebook->refresh();

        $this->assertTrue($ebook->isPublished());
        $this->assertNotNull($ebook->published_at);
    }

    public function test_an_ebook_can_be_unpublished_and_keeps_its_pages(): void
    {
        $ebook = Ebook::factory()->published()->create();
        $page = EbookPage::factory()->for($ebook)->create();

        $ebook->unpublish();
        $ebook->refresh();

        $this->assertSame(EbookStatus::Rascunho, $ebook->status);
        $this->assertNull($ebook->published_at);
        $this->assertDatabaseHas('ebook_pages', ['id' => $page->id]);
    }

    public function test_an_ebook_without_pages_cannot_be_published_from_the_panel(): void
    {
        $ebook = Ebook::factory()->create([
            'page_count' => 0,
            'preview_pages' => 0,
        ]);

        $this->assertFalse($ebook->canBePublished());
    }

    public function test_an_ebook_with_pages_and_valid_preview_can_be_published(): void
    {
        $ebook = Ebook::factory()->create([
            'page_count' => 2,
            'preview_pages' => 1,
        ]);

        for ($number = 1; $number <= 2; $number++) {
            EbookPage::factory()->for($ebook)->create(['number' => $number]);
        }

        $this->assertTrue($ebook->canBePublished());
    }

    public function test_an_ebook_with_fewer_pages_than_the_page_count_cannot_be_published(): void
    {
        $ebook = Ebook::factory()->create([
            'page_count' => 3,
            'preview_pages' => 1,
        ]);
        EbookPage::factory()->for($ebook)->create(['number' => 1]);

        $this->assertFalse($ebook->canBePublished());
    }

    public function test_an_ebook_with_more_preview_pages_than_pages_cannot_be_published(): void
    {
        $ebook = Ebook::factory()->create([
            'page_count' => 1,
            'preview_pages' => 2,
        ]);
        EbookPage::factory()->for($ebook)->create();

        $this->assertFalse($ebook->canBePublished());
    }

    public function test_a_processing_ebook_cannot_be_published(): void
    {
        $ebook = Ebook::factory()->processing()->create([
            'page_count' => 1,
            'preview_pages' => 1,
        ]);
        EbookPage::factory()->for($ebook)->create();

        $this->assertFalse($ebook->canBePublished());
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
        $this->assertTrue($disk['throw']);
        $this->assertStringEndsWith('storage/app/private/ebooks', str_replace('\\', '/', $disk['root']));
    }

    public function test_the_slug_is_unique(): void
    {
        Ebook::factory()->create(['slug' => 'maquilhagem-de-verao']);

        $this->expectException(QueryException::class);

        Ebook::factory()->create(['slug' => 'maquilhagem-de-verao']);
    }

    public function test_page_numbers_are_unique_per_ebook(): void
    {
        $ebook = Ebook::factory()->create();
        EbookPage::factory()->for($ebook)->number(1)->create();

        $this->expectException(QueryException::class);

        EbookPage::factory()->for($ebook)->number(1)->create();
    }

    public function test_page_numbers_can_repeat_across_ebooks(): void
    {
        $first = Ebook::factory()->create();
        $second = Ebook::factory()->create();

        EbookPage::factory()->for($first)->number(1)->create();
        EbookPage::factory()->for($second)->number(1)->create();

        $this->assertSame(2, EbookPage::query()->where('number', 1)->count());
    }
}
