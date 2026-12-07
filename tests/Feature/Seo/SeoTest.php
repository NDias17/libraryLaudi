<?php

namespace Tests\Feature\Seo;

use App\Models\Ebook;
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
            ->assertSee('Sitemap: '.url('/sitemap.xml'), false);
    }
}
