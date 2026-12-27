<?php

namespace Tests\Feature\Library;

use App\Models\Ebook;
use App\Models\Purchase;
use App\Models\ReadingProgress;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class LibraryIndexTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_library_groups_only_the_readers_approved_published_books(): void
    {
        $reader = User::factory()->create();
        $otherReader = User::factory()->create();

        $readingBook = Ebook::factory()->published()->create([
            'slug' => 'em-leitura',
            'title' => 'Em leitura',
            'page_count' => 10,
        ]);
        $toStartBook = Ebook::factory()->published()->create([
            'slug' => 'por-comecar',
            'title' => 'Por começar',
            'page_count' => 8,
        ]);
        $completedBook = Ebook::factory()->published()->create([
            'slug' => 'concluido',
            'title' => 'Concluído',
            'page_count' => 6,
        ]);
        $draft = Ebook::factory()->create([
            'slug' => 'rascunho',
            'title' => 'Rascunho',
        ]);
        $otherBook = Ebook::factory()->published()->create([
            'slug' => 'de-outra-leitora',
            'title' => 'De outra leitora',
        ]);
        $pendingBook = Ebook::factory()->published()->create([
            'slug' => 'em-validacao',
            'title' => 'Em validação',
        ]);

        Purchase::factory()->for($reader, 'user')->for($readingBook)->approved()->create();
        Purchase::factory()->for($reader, 'user')->for($toStartBook)->approved()->create();
        Purchase::factory()->for($reader, 'user')->for($completedBook)->approved()->create();
        Purchase::factory()->for($reader, 'user')->for($draft)->approved()->create();
        Purchase::factory()->for($otherReader, 'user')->for($otherBook)->approved()->create();
        $pending = Purchase::factory()
            ->for($reader, 'user')
            ->for($pendingBook)
            ->emValidacao()
            ->create();

        ReadingProgress::factory()
            ->for($reader, 'user')
            ->for($readingBook)
            ->atPage(4)
            ->create();

        ReadingProgress::factory()
            ->for($reader, 'user')
            ->for($completedBook)
            ->atPage(6)
            ->completed()
            ->create();

        ReadingProgress::factory()
            ->for($reader, 'user')
            ->for($otherBook)
            ->atPage(3)
            ->create();

        $this->actingAs($reader)
            ->get(route('library.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Library/Index')
                ->has('reading', 1)
                ->where('reading.0.slug', $readingBook->slug)
                ->where('reading.0.title', $readingBook->title)
                ->where('reading.0.page_count', 10)
                ->where('reading.0.progress.last_page', 4)
                ->where('reading.0.progress.percentage', 40)
                ->where('reading.0.action_url', route('leitor.show', [$readingBook, 4]))
                ->has('to_start', 1)
                ->where('to_start.0.slug', $toStartBook->slug)
                ->where('to_start.0.progress', null)
                ->where('to_start.0.action_url', route('leitor.show', [$toStartBook, 1]))
                ->has('completed', 1)
                ->where('completed.0.slug', $completedBook->slug)
                ->where('completed.0.progress.completed', true)
                ->where('completed.0.action_url', route('leitor.show', [$completedBook, 1]))
                ->where('pending_purchase.title', $pendingBook->title)
                ->where('pending_purchase.status', 'em_validacao')
                ->where('pending_purchase.url', route('purchases.show', $pending)));
    }

    public function test_the_pending_purchase_banner_is_private_and_prefers_the_latest_active_purchase(): void
    {
        $reader = User::factory()->create();
        $otherReader = User::factory()->create();

        $olderBook = Ebook::factory()->published()->create(['title' => 'Compra antiga']);
        $newerBook = Ebook::factory()->published()->create(['title' => 'Compra recente']);
        $rejectedBook = Ebook::factory()->published()->create(['title' => 'Compra rejeitada']);
        $otherBook = Ebook::factory()->published()->create(['title' => 'Compra de outra leitora']);

        Purchase::factory()
            ->for($reader, 'user')
            ->for($olderBook)
            ->emValidacao()
            ->create(['created_at' => now()->subHour()]);
        Purchase::factory()
            ->for($reader, 'user')
            ->for($rejectedBook)
            ->rejected()
            ->create(['created_at' => now()->subMinutes(20)]);
        $newer = Purchase::factory()
            ->for($reader, 'user')
            ->for($newerBook)
            ->create(['created_at' => now()->subMinutes(10)]);
        Purchase::factory()
            ->for($otherReader, 'user')
            ->for($otherBook)
            ->emValidacao()
            ->create(['created_at' => now()]);

        $this->actingAs($reader)
            ->get(route('library.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('pending_purchase.title', 'Compra recente')
                ->where('pending_purchase.status', 'aguarda_comprovativo')
                ->where('pending_purchase.url', route('purchases.show', $newer)));
    }

    public function test_a_reader_without_a_pending_purchase_sees_no_banner(): void
    {
        $reader = User::factory()->create();
        $ebook = Ebook::factory()->published()->create();
        $rejectedBook = Ebook::factory()->published()->create();

        Purchase::factory()->for($reader, 'user')->for($ebook)->approved()->create();
        Purchase::factory()->for($reader, 'user')->for($rejectedBook)->rejected()->create();

        $this->actingAs($reader)
            ->get(route('library.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('pending_purchase', null));
    }
}
