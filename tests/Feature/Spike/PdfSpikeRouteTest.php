<?php

namespace Tests\Feature\Spike;

use App\Models\Ebook;
use App\Models\EbookPage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PdfSpikeRouteTest extends TestCase
{
    use RefreshDatabase;

    public function test_published_ebook_page_renders_the_spike(): void
    {
        $ebook = Ebook::factory()->published()->create(['preview_pages' => 1]);
        EbookPage::factory()->for($ebook)->number(1)->create();

        $this->get(route('spike.pdf', [$ebook, 1]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Spike/PdfTest')
                ->where('ebook', $ebook->slug)
                ->where('page', 1)
                ->where('pageUrl', fn (string $url): bool => str_ends_with(
                    $url,
                    '/leitor/'.$ebook->slug.'/paginas/1'
                ))
            );
    }

    public function test_unpublished_ebook_is_not_found(): void
    {
        $ebook = Ebook::factory()->create();
        EbookPage::factory()->for($ebook)->number(1)->create();

        $this->get(route('spike.pdf', [$ebook, 1]))->assertNotFound();
    }

    public function test_missing_page_is_not_found(): void
    {
        $ebook = Ebook::factory()->published()->create();

        $this->get(route('spike.pdf', [$ebook, 2]))->assertNotFound();
    }
}
