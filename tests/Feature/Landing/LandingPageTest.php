<?php

namespace Tests\Feature\Landing;

use App\Models\Ebook;
use App\Models\Review;
use App\Models\SiteContent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class LandingPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
    }

    public function test_guests_see_the_landing_with_the_design_fallbacks(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Welcome')
                ->where('site.name', 'Laudi Maison')
                ->where('site.logo_url', null)
                ->where('featuredBooks', [])
                ->where('media.hero', null)
                ->where('media.sample', null)
                ->where('sampleUrl', route('biblioteca.index'))
                ->where('navigation.account', route('login'))
                ->where('provisional', true)
                ->where('content', fn (Collection $content): bool => $content['landing.hero.title'] === 'Beleza que se lê, página a página.'
                    && $content['landing.hero.primary_url'] === '/biblioteca'
                    && ! $content->has('landing.hero.eyebrow')
                    && ! $content->has('landing.hero.trust_line')
                    && $content['landing.contact.email'] === 'suporte@laudimaison.app'
                    && $content['landing.books.prices_validated'] === false
                    && count($content['landing.how.steps']) === 3
                    && count($content['landing.faq.items']) === 4)
            );
    }

    public function test_the_landing_uses_the_three_most_recent_published_books(): void
    {
        $older = Ebook::factory()->published()->create([
            'slug' => 'mais-antigo',
            'title' => 'Mais Antigo',
            'published_at' => now()->subDays(5),
        ]);
        $middle = Ebook::factory()->published()->create([
            'slug' => 'intermedio',
            'title' => 'Intermédio',
            'published_at' => now()->subDays(3),
        ]);
        $newer = Ebook::factory()->published()->create([
            'slug' => 'mais-recente',
            'title' => 'Mais Recente',
            'published_at' => now()->subDay(),
        ]);
        Ebook::factory()->published()->create([
            'slug' => 'fora-do-destaque',
            'published_at' => now()->subDays(8),
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('featuredBooks', 3)
                ->where('featuredBooks.0.slug', $newer->slug)
                ->where('featuredBooks.1.slug', $middle->slug)
                ->where('featuredBooks.2.slug', $older->slug)
                ->where('featuredBooks.0.url', url('/biblioteca/'.$newer->slug))
                ->missing('featuredBooks.0.original_path')
                ->missing('featuredBooks.0.cover_path')
                ->missing('featuredBooks.0.processing_error')
            );
    }

    public function test_featured_slugs_control_the_order_and_ignore_unpublished_books(): void
    {
        $first = Ebook::factory()->published()->create(['slug' => 'primeiro']);
        $second = Ebook::factory()->published()->create(['slug' => 'segundo']);
        $draft = Ebook::factory()->create(['slug' => 'rascunho']);

        SiteContent::put('landing.books.featured_slugs', [
            $second->slug,
            $draft->slug,
            $first->slug,
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('featuredBooks', 2)
                ->where('featuredBooks.0.slug', $second->slug)
                ->where('featuredBooks.1.slug', $first->slug)
            );
    }

    public function test_invalid_featured_slugs_fall_back_to_the_recent_books(): void
    {
        Ebook::factory()->published()->create(['slug' => 'recente', 'published_at' => now()]);
        Ebook::factory()->published()->create(['slug' => 'antigo', 'published_at' => now()->subDay()]);

        SiteContent::put('landing.books.featured_slugs', ['nao-existe']);

        $this->get(route('home'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('featuredBooks', 2)
                ->where('featuredBooks.0.slug', 'recente')
                ->where('featuredBooks.1.slug', 'antigo')
            );
    }

    public function test_duplicate_featured_slugs_do_not_duplicate_cards(): void
    {
        Ebook::factory()->published()->create(['slug' => 'primeiro']);
        Ebook::factory()->published()->create(['slug' => 'segundo']);

        SiteContent::put('landing.books.featured_slugs', [
            'primeiro',
            'primeiro',
            'segundo',
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('featuredBooks', 2)
                ->where('featuredBooks.0.slug', 'primeiro')
                ->where('featuredBooks.1.slug', 'segundo')
            );
    }

    public function test_featured_books_and_testimonials_show_only_visible_reviews(): void
    {
        $ebook = Ebook::factory()->published()->create([
            'slug' => 'livro-avaliado',
            'title' => 'Livro Avaliado',
        ]);

        Review::factory()->for($ebook, 'ebook')->create([
            'rating' => 5,
            'comment' => 'Uma leitura muito boa.',
        ]);
        Review::factory()->for($ebook, 'ebook')->create([
            'rating' => 3,
            'comment' => 'Gostei do ritmo.',
        ]);
        Review::factory()->for($ebook, 'ebook')->hidden('Motivo interno.')->create([
            'rating' => 1,
            'comment' => 'Não deve aparecer.',
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('featuredBooks.0.slug', 'livro-avaliado')
                ->where('featuredBooks.0.rating.count', 2)
                ->where('featuredBooks.0.rating.average', '4,0')
                ->where('testimonials', fn (Collection $items): bool => $items->count() === 2
                    && $items->contains(fn (array $item): bool => $item['comment'] === 'Uma leitura muito boa.')
                    && $items->contains(fn (array $item): bool => $item['comment'] === 'Gostei do ritmo.')
                    && ! $items->contains(fn (array $item): bool => $item['comment'] === 'Não deve aparecer.'))
            );
    }

    public function test_a_book_without_visible_reviews_has_an_empty_rating_and_no_testimonials(): void
    {
        Ebook::factory()->published()->create(['slug' => 'sem-avaliacoes']);
        Review::factory()->hidden('Oculta.')->create([
            'rating' => 1,
            'comment' => 'Não deve aparecer.',
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('featuredBooks.0.rating.count', 0)
                ->where('featuredBooks.0.rating.average', null)
                ->where('testimonials', [])
            );
    }

    public function test_edited_content_and_images_override_the_fallbacks(): void
    {
        SiteContent::putMany([
            'landing.hero.title' => 'Uma nova promessa editorial.',
            'landing.hero.primary_url' => '/biblioteca?campanha=hero',
            'landing.hero.image_path' => 'site-content/hero.jpg',
            'landing.sample.image_path' => 'site-content/leitor.jpg',
            'landing.books.prices_validated' => true,
            'landing.contact.email' => 'apoio@laudimaison.app',
            'landing.contact.whatsapp_number' => '+244 900 111 222',
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('media.hero', Storage::disk('public')->url('site-content/hero.jpg'))
                ->where('media.sample', Storage::disk('public')->url('site-content/leitor.jpg'))
                ->where('content', fn (Collection $content): bool => $content['landing.hero.title'] === 'Uma nova promessa editorial.'
                    && $content['landing.hero.primary_url'] === '/biblioteca?campanha=hero'
                    && $content['landing.books.prices_validated'] === true
                    && $content['landing.contact.email'] === 'apoio@laudimaison.app'
                    && $content['landing.contact.whatsapp_number'] === '+244 900 111 222')
            );
    }

    public function test_the_sample_points_to_the_first_featured_book_page(): void
    {
        Ebook::factory()->published()->create([
            'slug' => 'sem-amostra',
            'preview_pages' => 0,
        ]);
        Ebook::factory()->published()->create([
            'slug' => 'com-amostra',
            'preview_pages' => 3,
        ]);

        SiteContent::put('landing.books.featured_slugs', ['sem-amostra', 'com-amostra']);

        $this->get(route('home'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('sampleUrl', route('biblioteca.show', 'sem-amostra'))
            );
    }

    public function test_authenticated_readers_are_sent_to_their_library(): void
    {
        $reader = User::factory()->create();

        $this->actingAs($reader)
            ->get(route('home'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('navigation.account', route('library.index'))
                ->where('navigation.account_label', 'A minha biblioteca')
                ->where('navigation.account_native', false)
            );
    }

    public function test_staff_are_sent_directly_to_the_panel(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get(route('home'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('navigation.account', route('filament.admin.pages.dashboard'))
                ->where('navigation.account_label', 'Painel')
                ->where('navigation.account_native', true)
            );
    }

    public function test_the_public_book_page_receives_the_same_site_content(): void
    {
        $ebook = Ebook::factory()->published()->create(['slug' => 'livro-publico']);

        $this->get(route('biblioteca.show', $ebook))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Catalog/Show')
                ->where('site.name', 'Laudi Maison')
                ->where('navigation.library', route('biblioteca.index'))
                ->where('content', fn (Collection $content): bool => $content['landing.footer.description'] !== ''
                    && $content['landing.contact.pending_label'] === 'Contacto em preparação')
            );
    }
}
