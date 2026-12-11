<?php

namespace Tests\Feature\Seo;

use App\Models\Ebook;
use App\Models\Review;
use App\Models\SiteContent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class SeoTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_pages_receive_canonical_social_and_structured_data(): void
    {
        $ebook = Ebook::factory()->published()->create([
            'slug' => 'livro-seo',
            'title' => 'Livro SEO',
            'description' => 'Uma descrição para os motores de busca.',
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('seo.robots', 'index, follow')
                ->where('seo.canonical', url('/'))
                ->where('seo.type', 'website')
                ->where('seo.json_ld.0.@type', 'Organization')
            );

        $this->get(route('biblioteca.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('seo.robots', 'index, follow')
                ->where('seo.canonical', route('biblioteca.index'))
            );

        $this->get(route('biblioteca.show', $ebook))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('seo.robots', 'index, follow')
                ->where('seo.type', 'book')
                ->where('seo.canonical', route('biblioteca.show', $ebook))
                ->where('seo.title', 'Livro SEO — Laudi Maison')
                ->where('seo.json_ld', fn (Collection $jsonLd): bool => $jsonLd[0]['@type'] === 'Book'
                    && $jsonLd[0]['name'] === 'Livro SEO')
            );
    }

    public function test_the_book_json_ld_includes_only_visible_review_aggregates(): void
    {
        $ebook = Ebook::factory()->published()->create([
            'slug' => 'livro-com-avaliacoes',
            'title' => 'Livro com avaliações',
        ]);
        $ana = User::factory()->create(['name' => 'Ana Silva']);
        $bruno = User::factory()->create(['name' => 'Bruno Costa']);

        Review::factory()->for($ebook, 'ebook')->for($ana, 'user')->create([
            'rating' => 5,
            'comment' => 'Excelente leitura.',
        ]);
        Review::factory()->for($ebook, 'ebook')->for($bruno, 'user')->create([
            'rating' => 4,
            'comment' => 'Muito bom.',
        ]);
        Review::factory()->for($ebook, 'ebook')->hidden('Oculta.')->create([
            'rating' => 1,
            'comment' => 'Não deve aparecer.',
        ]);

        $this->get(route('biblioteca.show', $ebook))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('seo.json_ld.0.aggregateRating.ratingValue', 4.5)
                ->where('seo.json_ld.0.aggregateRating.reviewCount', 2)
                ->where('seo.json_ld.0.review', fn (Collection $reviews): bool => $reviews->count() === 2
                    && $reviews->contains(fn (array $review): bool => $review['author']['name'] === 'Ana'
                        && $review['reviewBody'] === 'Excelente leitura.')
                    && $reviews->contains(fn (array $review): bool => $review['author']['name'] === 'Bruno'
                        && $review['reviewBody'] === 'Muito bom.')
                    && ! $reviews->contains(fn (array $review): bool => $review['reviewBody'] === 'Não deve aparecer.'))
            );
    }

    public function test_the_book_json_ld_omits_reviews_when_every_review_is_hidden(): void
    {
        $ebook = Ebook::factory()->published()->create();
        Review::factory()->for($ebook, 'ebook')->hidden('Oculta.')->create([
            'rating' => 1,
            'comment' => 'Não deve aparecer.',
        ]);

        $this->get(route('biblioteca.show', $ebook))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->missing('seo.json_ld.0.aggregateRating')
                ->missing('seo.json_ld.0.review')
            );
    }

    public function test_legal_pages_use_site_content_metadata_but_stay_noindex_until_approval(): void
    {
        SiteContent::put('legal.terms.title', 'Termos finais');
        SiteContent::put(
            'legal.terms.body',
            "## 1. Identificação\n\n**Texto** dos [termos](/termos) aprovado.",
        );

        $this->get(route('legal.terms'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('seo.robots', 'noindex, follow')
                ->where('seo.canonical', route('legal.terms'))
                ->where('seo.title', 'Termos finais — Laudi Maison')
                ->where('seo.description', '1. Identificação Texto dos termos aprovado.')
            );

        $this->get(route('legal.privacy'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('seo.robots', 'noindex, follow')
                ->where('seo.canonical', route('legal.privacy'))
                ->where('seo.title', 'Privacidade — Laudi Maison')
            );
    }

    public function test_private_pages_are_noindex(): void
    {
        $reader = User::factory()->create();

        foreach ([
            route('dashboard'),
            route('library.index'),
            route('notes.index'),
        ] as $url) {
            $this->actingAs($reader)
                ->get($url)
                ->assertOk()
                ->assertInertia(fn (Assert $page) => $page
                    ->where('seo.robots', 'noindex, nofollow')
                );
        }
    }

    public function test_the_sitemap_lists_the_landing_catalogue_and_published_books(): void
    {
        $published = Ebook::factory()->published()->create(['slug' => 'publicado-seo']);
        Ebook::factory()->create(['slug' => 'rascunho-seo']);

        $response = $this->get('/sitemap.xml')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
            ->assertSee(route('home'), false)
            ->assertSee(route('biblioteca.index'), false)
            ->assertSee(route('biblioteca.show', $published), false)
            ->assertDontSee('rascunho-seo');
    }

    public function test_robots_points_to_the_sitemap_and_blocks_private_areas(): void
    {
        $this->get('/robots.txt')
            ->assertOk()
            ->assertHeader('Content-Type', 'text/plain; charset=UTF-8')
            ->assertSee('Disallow: /painel', false)
            ->assertSee('Disallow: /leitor', false)
            ->assertSee('Disallow: /biblioteca/medalhas', false)
            ->assertSee('Disallow: /verify-email', false)
            ->assertSee('Disallow: /confirm-password', false)
            ->assertSee('Disallow: /forgot-password', false)
            ->assertSee('Disallow: /reset-password', false)
            ->assertSee('Sitemap: '.url('/sitemap.xml'), false);
    }

    public function test_the_json_ld_is_serialised_without_allowing_script_injection(): void
    {
        $ebook = Ebook::factory()->published()->create([
            'slug' => 'livro-malicioso',
            'title' => '</script><script>alert(1)</script>',
            'description' => '</script><img src=x onerror=alert(2)>',
        ]);

        $this->get(route('biblioteca.show', $ebook))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('seo.json_ld_html', fn (string $html): bool => ! str_contains($html, '</script')
                    && ! str_contains($html, '<script')
                    && str_contains($html, '\u003C/script\u003E'))
            );
    }

    public function test_the_organization_logo_is_omitted_when_no_logo_is_configured(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->missing('seo.json_ld.0.logo')
                ->where('seo.json_ld.0.@type', 'Organization')
            );
    }

    public function test_the_catalogue_description_comes_from_site_content(): void
    {
        SiteContent::put('site.catalog_meta_description', 'Descrição do catálogo definida no painel.');

        $this->get(route('biblioteca.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('seo.description', 'Descrição do catálogo definida no painel.')
            );
    }
}
