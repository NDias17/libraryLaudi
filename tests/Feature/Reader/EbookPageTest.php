<?php

namespace Tests\Feature\Reader;

use App\Contracts\PurchasePolicy;
use App\Models\Ebook;
use App\Models\EbookPage;
use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Mockery;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Tests\TestCase;

class EbookPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake(Ebook::CONTENT_DISK);
    }

    private function createPage(Ebook $ebook, int $number, string $content = '%PDF-1.4 pagina'): EbookPage
    {
        $page = EbookPage::factory()->for($ebook)->number($number)->create();
        Storage::disk(Ebook::CONTENT_DISK)->put($page->file_path, $content);

        return $page;
    }

    public function test_preview_page_is_available_to_guests(): void
    {
        $ebook = Ebook::factory()->published()->create(['preview_pages' => 2]);
        $page = $this->createPage($ebook, 1);

        $response = $this->get(route('leitor.pagina', [$ebook, $page->number]));

        $response->assertOk();
        $this->assertInstanceOf(StreamedResponse::class, $response->baseResponse);

        ob_start();
        $response->baseResponse->sendContent();
        $content = ob_get_clean();

        $this->assertSame('%PDF-1.4 pagina', $content);
    }

    public function test_page_beyond_preview_is_denied_to_guests(): void
    {
        $ebook = Ebook::factory()->published()->create(['preview_pages' => 1]);
        $this->createPage($ebook, 2);

        $this->get(route('leitor.pagina', [$ebook, 2]))->assertForbidden();
    }

    public function test_page_beyond_preview_is_denied_without_an_approved_purchase(): void
    {
        $ebook = Ebook::factory()->published()->create(['preview_pages' => 1]);
        $this->createPage($ebook, 2);

        $this->actingAs(User::factory()->create())
            ->get(route('leitor.pagina', [$ebook, 2]))
            ->assertForbidden();
    }

    public function test_page_beyond_preview_is_served_with_an_approved_purchase(): void
    {
        $ebook = Ebook::factory()->published()->create(['preview_pages' => 1]);
        $this->createPage($ebook, 2);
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
            ->get(route('leitor.pagina', [$ebook, 2]))
            ->assertOk();
    }

    public function test_a_page_from_another_ebook_is_not_served(): void
    {
        $ebook = Ebook::factory()->published()->create(['preview_pages' => 5]);
        $this->createPage($ebook, 2);
        $other = Ebook::factory()->published()->create(['preview_pages' => 5]);

        $this->get(route('leitor.pagina', [$other, 2]))->assertNotFound();
    }

    public function test_a_missing_page_returns_not_found(): void
    {
        $ebook = Ebook::factory()->published()->create(['preview_pages' => 5]);
        $this->createPage($ebook, 1);

        $this->get(route('leitor.pagina', [$ebook, 2]))->assertNotFound();
    }

    public function test_the_response_has_private_cache_headers(): void
    {
        $ebook = Ebook::factory()->published()->create(['preview_pages' => 1]);
        $this->createPage($ebook, 1);

        $response = $this->get(route('leitor.pagina', [$ebook, 1]));

        $response->assertOk();
        $response->assertHeader('X-Content-Type-Options', 'nosniff');

        $cacheControl = (string) $response->headers->get('Cache-Control');
        $this->assertStringContainsString('private', $cacheControl);
        $this->assertStringContainsString('no-store', $cacheControl);
        $this->assertStringNotContainsString('public', $cacheControl);
    }

    public function test_the_request_limit_is_active(): void
    {
        RateLimiter::for('leitor-pagina', fn (Request $request): Limit => Limit::perMinute(2)->by('teste'));

        $ebook = Ebook::factory()->published()->create(['preview_pages' => 3]);
        $this->createPage($ebook, 1);
        $url = route('leitor.pagina', [$ebook, 1]);

        $this->get($url)->assertOk();
        $this->get($url)->assertOk();
        $this->get($url)->assertStatus(429);
    }

    public function test_a_draft_ebook_does_not_serve_pages(): void
    {
        $ebook = Ebook::factory()->create(['preview_pages' => 2]);
        $this->createPage($ebook, 1);

        $this->get(route('leitor.pagina', [$ebook, 1]))->assertNotFound();
    }

    public function test_a_missing_file_returns_not_found(): void
    {
        $ebook = Ebook::factory()->published()->create(['preview_pages' => 2]);
        EbookPage::factory()->for($ebook)->number(1)->create();

        $this->get(route('leitor.pagina', [$ebook, 1]))->assertNotFound();
    }

    public function test_an_invalid_page_number_returns_not_found(): void
    {
        $ebook = Ebook::factory()->published()->create(['preview_pages' => 5]);
        $this->createPage($ebook, 1);

        $this->get(route('leitor.pagina', [$ebook, 0]))->assertNotFound();
        $this->get(route('leitor.pagina', [$ebook, -1]))->assertNotFound();
    }
}
