<?php

namespace Tests\Feature\Reader;

use App\Models\Ebook;
use App\Models\EbookPage;
use App\Models\Favorite;
use App\Models\Purchase;
use App\Models\ReadingProgress;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ReadingProgressTest extends TestCase
{
    use RefreshDatabase;

    private function ebookWithPages(int $pageCount = 5, int $previewPages = 2): Ebook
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

    private function approve(User $user, Ebook $ebook): void
    {
        Purchase::factory()
            ->approved()
            ->for($user, 'user')
            ->for($ebook, 'ebook')
            ->create();
    }

    public function test_a_guest_cannot_save_progress(): void
    {
        $ebook = $this->ebookWithPages();

        $this->postJson(route('leitor.progresso', $ebook), ['page' => 1])
            ->assertUnauthorized();

        $this->assertDatabaseCount('reading_progress', 0);
    }

    public function test_a_reader_can_save_progress_on_a_preview_page(): void
    {
        $reader = User::factory()->create();
        $ebook = $this->ebookWithPages();

        $this->actingAs($reader)
            ->postJson(route('leitor.progresso', $ebook), ['page' => 2])
            ->assertOk()
            ->assertJsonPath('last_page', 2)
            ->assertJsonPath('page_count', 5)
            ->assertJsonPath('percentage', 40)
            ->assertJsonPath('completed', false);

        $this->assertDatabaseHas('reading_progress', [
            'user_id' => $reader->id,
            'ebook_id' => $ebook->id,
            'last_page' => 2,
            'completed_at' => null,
        ]);
    }

    public function test_progress_beyond_the_preview_is_rejected(): void
    {
        $reader = User::factory()->create();
        $ebook = $this->ebookWithPages(pageCount: 5, previewPages: 2);

        $this->actingAs($reader)
            ->postJson(route('leitor.progresso', $ebook), ['page' => 3])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('page');

        $this->assertDatabaseCount('reading_progress', 0);
    }

    public function test_progress_rejects_a_page_that_does_not_exist_even_if_page_count_is_higher(): void
    {
        $reader = User::factory()->create();
        $ebook = Ebook::factory()->published()->create([
            'page_count' => 5,
            'preview_pages' => 5,
        ]);

        for ($number = 1; $number <= 3; $number++) {
            EbookPage::factory()->for($ebook)->number($number)->create();
        }

        $this->approve($reader, $ebook);

        $this->actingAs($reader)
            ->postJson(route('leitor.progresso', $ebook), ['page' => 4])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('page');

        $this->assertDatabaseCount('reading_progress', 0);
    }

    public function test_completion_uses_the_last_existing_page_when_page_count_is_stale(): void
    {
        $reader = User::factory()->create();
        $ebook = Ebook::factory()->published()->create([
            'page_count' => 5,
            'preview_pages' => 5,
        ]);

        for ($number = 1; $number <= 3; $number++) {
            EbookPage::factory()->for($ebook)->number($number)->create();
        }

        $this->approve($reader, $ebook);

        $this->actingAs($reader)
            ->postJson(route('leitor.progresso', $ebook), ['page' => 3])
            ->assertOk()
            ->assertJsonPath('page_count', 3)
            ->assertJsonPath('percentage', 100)
            ->assertJsonPath('completed', true);

        $this->assertDatabaseHas('reading_progress', [
            'user_id' => $reader->id,
            'ebook_id' => $ebook->id,
            'last_page' => 3,
        ]);
    }

    public function test_reopening_a_completed_book_clears_completion(): void
    {
        $reader = User::factory()->create();
        $ebook = $this->ebookWithPages(pageCount: 3);
        $this->approve($reader, $ebook);

        ReadingProgress::factory()
            ->for($reader, 'user')
            ->for($ebook, 'ebook')
            ->atPage(3)
            ->completed()
            ->create();

        $this->actingAs($reader)
            ->postJson(route('leitor.progresso', $ebook), ['page' => 1])
            ->assertOk()
            ->assertJsonPath('last_page', 1)
            ->assertJsonPath('percentage', 33)
            ->assertJsonPath('completed', false);

        $progress = ReadingProgress::query()->firstOrFail();

        $this->assertNull($progress->completed_at);
        $this->assertFalse($progress->isCompleted());
    }

    public function test_a_purchase_unlocks_the_last_page_and_marks_the_book_completed(): void
    {
        $reader = User::factory()->create();
        $ebook = $this->ebookWithPages();
        $this->approve($reader, $ebook);

        $this->actingAs($reader)
            ->postJson(route('leitor.progresso', $ebook), ['page' => 5])
            ->assertOk()
            ->assertJsonPath('last_page', 5)
            ->assertJsonPath('percentage', 100)
            ->assertJsonPath('completed', true);

        $progress = ReadingProgress::query()->firstOrFail();

        $this->assertSame(5, $progress->last_page);
        $this->assertTrue($progress->isCompleted());
        $this->assertNotNull($progress->completed_at);
    }

    public function test_progress_updates_the_same_row_instead_of_duplicating(): void
    {
        $reader = User::factory()->create();
        $ebook = $this->ebookWithPages();
        $this->approve($reader, $ebook);

        $this->actingAs($reader)
            ->postJson(route('leitor.progresso', $ebook), ['page' => 2])
            ->assertOk();

        $this->actingAs($reader)
            ->postJson(route('leitor.progresso', $ebook), ['page' => 4])
            ->assertOk();

        $this->assertDatabaseCount('reading_progress', 1);
        $this->assertDatabaseHas('reading_progress', [
            'user_id' => $reader->id,
            'ebook_id' => $ebook->id,
            'last_page' => 4,
        ]);
    }

    public function test_staff_cannot_save_progress(): void
    {
        $ebook = $this->ebookWithPages();

        foreach ([User::factory()->admin()->create(), User::factory()->developer()->create()] as $staff) {
            $this->actingAs($staff)
                ->postJson(route('leitor.progresso', $ebook), ['page' => 1])
                ->assertForbidden();
        }

        $this->assertDatabaseCount('reading_progress', 0);
    }

    public function test_the_reader_resumes_on_the_last_page_when_no_page_is_given(): void
    {
        $reader = User::factory()->create();
        $ebook = $this->ebookWithPages();
        $this->approve($reader, $ebook);

        ReadingProgress::factory()
            ->for($reader, 'user')
            ->for($ebook, 'ebook')
            ->atPage(3)
            ->create();

        $this->actingAs($reader)
            ->get(route('leitor.show', $ebook))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Reader/Show')
                ->where('initialPage', 3)
                ->where('canRead', true)
                ->where('progressUrl', route('leitor.progresso', $ebook))
            );
    }

    public function test_a_completed_book_reopens_on_the_first_page(): void
    {
        $reader = User::factory()->create();
        $ebook = $this->ebookWithPages();
        $this->approve($reader, $ebook);

        ReadingProgress::factory()
            ->for($reader, 'user')
            ->for($ebook, 'ebook')
            ->atPage(5)
            ->completed()
            ->create();

        $this->actingAs($reader)
            ->get(route('leitor.show', $ebook))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('initialPage', 1)
            );
    }

    public function test_a_missing_saved_page_falls_back_to_the_first_page(): void
    {
        $reader = User::factory()->create();
        $ebook = $this->ebookWithPages(pageCount: 3);
        $this->approve($reader, $ebook);

        ReadingProgress::factory()
            ->for($reader, 'user')
            ->for($ebook, 'ebook')
            ->atPage(99)
            ->create();

        $this->actingAs($reader)
            ->get(route('leitor.show', $ebook))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('initialPage', 1)
            );
    }

    public function test_the_library_shows_continue_reading_and_favorite_progress(): void
    {
        $reader = User::factory()->create();
        $ebook = $this->ebookWithPages();
        $this->approve($reader, $ebook);

        Favorite::factory()
            ->for($reader, 'user')
            ->for($ebook, 'ebook')
            ->create();

        ReadingProgress::factory()
            ->for($reader, 'user')
            ->for($ebook, 'ebook')
            ->atPage(2)
            ->create();

        $this->actingAs($reader)
            ->get(route('library.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('continue_reading.title', $ebook->title)
                ->where('continue_reading.progress.last_page', 2)
                ->where('continue_reading.progress.percentage', 40)
                ->where('continue_reading.progress.completed', false)
                ->where(
                    'continue_reading.progress.reader_url',
                    route('leitor.show', [$ebook, 2]),
                )
                ->where('favorites.0.progress.last_page', 2)
                ->where('favorites.0.progress.percentage', 40)
            );
    }

    public function test_the_library_does_not_show_another_readers_progress(): void
    {
        $reader = User::factory()->create();
        $otherReader = User::factory()->create();
        $ebook = $this->ebookWithPages();

        Favorite::factory()
            ->for($otherReader, 'user')
            ->for($ebook, 'ebook')
            ->create();

        ReadingProgress::factory()
            ->for($otherReader, 'user')
            ->for($ebook, 'ebook')
            ->atPage(4)
            ->create();

        $this->actingAs($reader)
            ->get(route('library.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('continue_reading', null)
                ->has('favorites', 0)
            );
    }

    public function test_the_book_page_offers_continue_reading_and_reler(): void
    {
        $reader = User::factory()->create();
        $ebook = $this->ebookWithPages();
        $this->approve($reader, $ebook);

        ReadingProgress::factory()
            ->for($reader, 'user')
            ->for($ebook, 'ebook')
            ->atPage(3)
            ->create();

        $this->actingAs($reader)
            ->get(route('biblioteca.show', $ebook))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('purchase_cta.label', 'Continuar a ler')
                ->where('purchase_cta.url', route('leitor.show', $ebook))
                ->where('reading_progress.percentage', 60)
                ->where('reading_progress.last_page', 3)
            );

        ReadingProgress::query()->firstOrFail()->markCompleted();

        $this->actingAs($reader)
            ->get(route('biblioteca.show', $ebook))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('purchase_cta.label', 'Reler')
                ->where('purchase_cta.url', route('leitor.show', $ebook))
                ->where('reading_progress.completed', true)
            );
    }
}
