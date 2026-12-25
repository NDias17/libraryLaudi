<?php

namespace Tests\Feature\Reader;

use App\Contracts\PurchasePolicy;
use App\Models\Ebook;
use App\Models\EbookPage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Mockery;
use Tests\TestCase;

class EbookReaderTest extends TestCase
{
    use RefreshDatabase;

    private function ebookWithPages(int $pageCount = 3, int $previewPages = 1): Ebook
    {
        $ebook = Ebook::factory()->published()->create([
            'page_count' => $pageCount,
            'preview_pages' => $previewPages,
        ]);

        for ($number = 1; $number <= $pageCount; $number++) {
            EbookPage::factory()->for($ebook)->number($number)->create([
                'width' => 600,
                'height' => 800,
            ]);
        }

        return $ebook;
    }

    public function test_guest_can_open_the_first_preview_page(): void
    {
        $ebook = $this->ebookWithPages();
        $ebook->forceFill(['title' => 'O guia da leitora'])->save();

        $this->get(route('leitor.show', [$ebook, 1]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Reader/Show')
                ->where('ebook.title', 'O guia da leitora')
                ->where('initialPage', 1)
                ->where('canRead', true)
                ->where('maxAccessiblePage', 1)
                ->where('ebook.pageCount', 3)
                ->has('pages', 3)
                ->where('pages.0.number', 1)
                ->where('pages.0.width', 600)
                ->where('pages.0.rotation', 0)
                ->missing('pages.0.file_path')
                ->where('pageUrl', route('leitor.pagina', [$ebook, 1]))
                ->where(
                    'pageUrlTemplate',
                    route('leitor.pagina', [$ebook, '__page__']),
                )
                ->where(
                    'readerUrlTemplate',
                    route('leitor.show', [$ebook, '__page__']),
                )
                ->where('progressUrl', route('leitor.progresso', $ebook))
                ->where(
                    'pageVisibleUrlTemplate',
                    route('leitor.paginas.visivel', [$ebook, '__page__']),
                )
                ->where(
                    'pageReadUrlTemplate',
                    route('leitor.paginas.lida', [$ebook, '__page__']),
                )
            );
    }

    public function test_ebook_without_preview_pages_has_no_content_url(): void
    {
        $ebook = $this->ebookWithPages(pageCount: 2, previewPages: 0);

        $this->get(route('leitor.show', [$ebook, 1]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Reader/Show')
                ->where('canRead', false)
                ->where('maxAccessiblePage', 0)
                ->where('pageUrl', null)
            );
    }

    public function test_default_page_is_the_first_page(): void
    {
        $ebook = $this->ebookWithPages();

        $this->get(route('leitor.show', $ebook))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Reader/Show')
                ->where('initialPage', 1)
            );
    }

    public function test_page_beyond_preview_is_rendered_without_a_content_url(): void
    {
        $ebook = $this->ebookWithPages(pageCount: 3, previewPages: 1);

        $this->get(route('leitor.show', [$ebook, 2]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Reader/Show')
                ->where('initialPage', 2)
                ->where('canRead', false)
                ->where('maxAccessiblePage', 1)
                ->where('pageUrl', null)
            );
    }

    public function test_purchase_unlocks_all_pages(): void
    {
        $ebook = $this->ebookWithPages(pageCount: 3, previewPages: 1);
        $user = User::factory()->create();

        $this->mock(PurchasePolicy::class)
            ->shouldReceive('hasApprovedPurchase')
            ->once()
            ->with(
                Mockery::on(fn (User $candidate): bool => $candidate->is($user)),
                Mockery::on(fn (Ebook $candidate): bool => $candidate->is($ebook)),
            )
            ->andReturn(true);

        $this->actingAs($user)
            ->get(route('leitor.show', [$ebook, 3]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Reader/Show')
                ->where('initialPage', 3)
                ->where('canRead', true)
                ->where('maxAccessiblePage', 3)
                ->where('pageUrl', route('leitor.pagina', [$ebook, 3]))
            );
    }

    public function test_unpublished_ebook_is_not_found(): void
    {
        $ebook = Ebook::factory()->create();
        EbookPage::factory()->for($ebook)->number(1)->create();

        $this->get(route('leitor.show', [$ebook, 1]))->assertNotFound();
    }

    public function test_missing_page_is_not_found(): void
    {
        $ebook = $this->ebookWithPages();

        $this->get(route('leitor.show', [$ebook, 4]))->assertNotFound();
    }

    public function test_page_zero_is_not_found(): void
    {
        $ebook = $this->ebookWithPages();

        $this->get(route('leitor.show', [$ebook, 0]))->assertNotFound();
    }
}
