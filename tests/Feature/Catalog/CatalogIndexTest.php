<?php

namespace Tests\Feature\Catalog;

use App\Enums\EbookStatus;
use App\Models\Ebook;
use App\Models\Review;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class CatalogIndexTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_can_open_the_library(): void
    {
        $ebook = Ebook::factory()->published()->create([
            'title' => 'Livro Publicado',
            'slug' => 'livro-publicado',
            'price_kz' => 2500,
            'page_count' => 12,
        ]);

        $this->get(route('biblioteca.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Catalog/Index')
                ->has('ebooks.data', 1)
                ->where('ebooks.data.0.slug', $ebook->slug)
                ->where('ebooks.data.0.title', $ebook->title)
                ->where('ebooks.data.0.price_kz', 2500)
                ->where('ebooks.data.0.page_count', 12)
                ->where('ebooks.total', 1)
            );
    }

    public function test_only_published_ebooks_are_listed(): void
    {
        $published = Ebook::factory()->published()->create([
            'title' => 'Publicado',
            'slug' => 'publicado',
        ]);

        Ebook::factory()->create([
            'title' => 'Rascunho',
            'slug' => 'rascunho',
        ]);
        Ebook::factory()->processing()->create([
            'title' => 'A processar',
            'slug' => 'a-processar',
        ]);
        Ebook::factory()->create([
            'title' => 'Falhou',
            'slug' => 'falhou',
            'status' => EbookStatus::Falhou,
        ]);

        $this->get(route('biblioteca.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('ebooks.data', 1)
                ->where('ebooks.data.0.slug', $published->slug)
                ->where('ebooks.total', 1)
            );
    }

    public function test_ebooks_are_ordered_by_publication_date_descending(): void
    {
        $older = Ebook::factory()->published()->create([
            'title' => 'Mais Antigo',
            'slug' => 'mais-antigo',
            'published_at' => now()->subDays(3),
        ]);
        $newer = Ebook::factory()->published()->create([
            'title' => 'Mais Recente',
            'slug' => 'mais-recente',
            'published_at' => now()->subDay(),
        ]);

        $this->get(route('biblioteca.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('ebooks.data', 2)
                ->where('ebooks.data.0.slug', $newer->slug)
                ->where('ebooks.data.1.slug', $older->slug)
            );
    }

    public function test_the_library_is_paginated_by_twelve(): void
    {
        Ebook::factory()->published()->count(13)->create();

        // Os rascunhos não entram na contagem da paginação.
        Ebook::factory()->count(3)->create();

        $this->get(route('biblioteca.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('ebooks.data', 12)
                ->where('ebooks.per_page', 12)
                ->where('ebooks.total', 13)
                ->where('ebooks.current_page', 1)
                ->where('ebooks.last_page', 2)
            );

        $this->get(route('biblioteca.index', ['page' => 2]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('ebooks.data', 1)
                ->where('ebooks.current_page', 2)
                ->where('ebooks.last_page', 2)
            );
    }

    public function test_each_card_receives_only_visible_review_aggregates(): void
    {
        $ebook = Ebook::factory()->published()->create(['slug' => 'livro-com-avaliacoes']);

        Review::factory()->for($ebook, 'ebook')->create(['rating' => 5]);
        Review::factory()->for($ebook, 'ebook')->create(['rating' => 4]);
        Review::factory()->for($ebook, 'ebook')->hidden('Oculta.')->create(['rating' => 1]);

        $this->get(route('biblioteca.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('ebooks.data.0.slug', $ebook->slug)
                ->where('ebooks.data.0.rating.count', 2)
                ->where('ebooks.data.0.rating.average', '4,5')
            );
    }

    public function test_a_card_without_visible_reviews_has_a_null_average(): void
    {
        Ebook::factory()->published()->create(['slug' => 'sem-avaliacoes']);
        Review::factory()->hidden('Oculta.')->create(['rating' => 1]);

        $this->get(route('biblioteca.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('ebooks.data.0.rating.count', 0)
                ->where('ebooks.data.0.rating.average', null)
            );
    }

    public function test_each_card_has_a_public_cover_url_or_null(): void
    {
        $withCover = Ebook::factory()->published()->create([
            'title' => 'A com capa',
            'slug' => 'a-com-capa',
            'cover_path' => 'capas/capa.jpg',
        ]);
        $withoutCover = Ebook::factory()->published()->create([
            'title' => 'B sem capa',
            'slug' => 'b-sem-capa',
            'cover_path' => null,
        ]);

        $this->get(route('biblioteca.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where(
                    'ebooks.data.0.cover_url',
                    Storage::disk(Ebook::COVER_DISK)->url(
                        $withCover->cover_path,
                    ),
                )
                ->where('ebooks.data.1.cover_url', null)
                ->where('ebooks.data.1.slug', $withoutCover->slug)
            );
    }

    public function test_each_card_links_to_the_book_page(): void
    {
        $ebook = Ebook::factory()->published()->create([
            'slug' => 'livro-a-ler',
        ]);

        $this->get(route('biblioteca.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where(
                    'ebooks.data.0.url',
                    url('/biblioteca/'.$ebook->slug),
                )
            );
    }

    public function test_the_card_summary_is_shortened(): void
    {
        $description = str_repeat('Uma descrição longa para o cartão. ', 10);

        Ebook::factory()->published()->create([
            'description' => $description,
        ]);

        $this->get(route('biblioteca.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where(
                    'ebooks.data.0.summary',
                    Str::limit(Str::squish($description), 160),
                )
            );
    }

    public function test_private_paths_and_processing_details_are_not_exposed(): void
    {
        Ebook::factory()->published()->create([
            'original_path' => 'originals/privado.pdf',
            'processing_error' => 'detalhe privado do processamento',
        ]);

        $this->get(route('biblioteca.index'))
            ->assertOk()
            ->assertDontSee('original_path')
            ->assertDontSee('originals/privado.pdf')
            ->assertDontSee('processing_error')
            ->assertDontSee('detalhe privado do processamento')
            ->assertInertia(fn (Assert $page) => $page
                ->missing('ebooks.data.0.original_path')
                ->missing('ebooks.data.0.cover_path')
                ->missing('ebooks.data.0.processing_error')
            );
    }

    public function test_the_empty_library_has_an_empty_state(): void
    {
        $this->get(route('biblioteca.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Catalog/Index')
                ->has('ebooks.data', 0)
                ->where('ebooks.total', 0)
                ->where('ebooks.current_page', 1)
                ->where('ebooks.last_page', 1)
            );
    }
}
