<?php

namespace Tests\Feature\Catalog;

use App\Enums\EbookStatus;
use App\Models\Ebook;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class CatalogShowTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_can_open_a_published_ebook(): void
    {
        $ebook = Ebook::factory()->published()->create([
            'title' => 'Segredos da Maquilhagem',
            'slug' => 'segredos-da-maquilhagem',
            'description' => 'Um guia completo para a rotina diária.',
            'cover_path' => 'capas/segredos.jpg',
            'price_kz' => 4500,
            'page_count' => 20,
            'preview_pages' => 3,
        ]);

        $this->get(route('biblioteca.show', $ebook))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Catalog/Show')
                ->where('ebook.slug', $ebook->slug)
                ->where('ebook.title', $ebook->title)
                ->where('ebook.description', $ebook->description)
                ->where(
                    'ebook.cover_url',
                    Storage::disk(Ebook::COVER_DISK)->url(
                        $ebook->cover_path,
                    ),
                )
                ->where('ebook.price_kz', 4500)
                ->where('ebook.page_count', 20)
                ->where('ebook.preview_pages', 3)
                ->where(
                    'ebook.sample_url',
                    route('leitor.show', [$ebook, 1]),
                )
                ->where('library_url', route('biblioteca.index'))
            );
    }

    public function test_unpublished_ebooks_are_not_found(): void
    {
        $draft = Ebook::factory()->create(['slug' => 'rascunho']);
        $processing = Ebook::factory()->processing()->create([
            'slug' => 'a-processar',
        ]);
        $failed = Ebook::factory()->create([
            'slug' => 'falhou',
            'status' => EbookStatus::Falhou,
        ]);

        foreach ([$draft, $processing, $failed] as $ebook) {
            $this->get(route('biblioteca.show', $ebook))
                ->assertNotFound();
        }
    }

    public function test_an_unknown_slug_is_not_found(): void
    {
        $this->get('/biblioteca/nao-existe')->assertNotFound();
    }

    public function test_an_ebook_without_a_cover_gets_a_null_cover_url(): void
    {
        $ebook = Ebook::factory()->published()->create([
            'cover_path' => null,
        ]);

        $this->get(route('biblioteca.show', $ebook))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('ebook.cover_url', null)
            );
    }

    public function test_private_paths_and_processing_details_are_not_exposed(): void
    {
        $ebook = Ebook::factory()->published()->create([
            'original_path' => 'originals/privado.pdf',
            'processing_error' => 'detalhe privado do processamento',
        ]);

        $this->get(route('biblioteca.show', $ebook))
            ->assertOk()
            ->assertDontSee('original_path')
            ->assertDontSee('originals/privado.pdf')
            ->assertDontSee('processing_error')
            ->assertDontSee('detalhe privado do processamento')
            ->assertInertia(fn (Assert $page) => $page
                ->missing('ebook.original_path')
                ->missing('ebook.cover_path')
                ->missing('ebook.processing_error')
            );
    }

    public function test_the_sample_url_opens_the_reader_on_page_one(): void
    {
        $ebook = Ebook::factory()->published()->create();

        $this->get(route('biblioteca.show', $ebook))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where(
                    'ebook.sample_url',
                    route('leitor.show', [$ebook, 1]),
                )
            );
    }
}
