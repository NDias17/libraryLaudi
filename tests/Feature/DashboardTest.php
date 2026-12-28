<?php

namespace Tests\Feature;

use App\Enums\EbookStatus;
use App\Models\Ebook;
use App\Models\Favorite;
use App\Models\Note;
use App\Models\Purchase;
use App\Models\ReadingProgress;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_reader_without_data_sees_empty_states(): void
    {
        $reader = User::factory()->create();

        $response = $this->actingAs($reader)->get('/dashboard');

        $response->assertOk();
        $response->assertSee('noindex, nofollow');
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Dashboard')
            ->where('rhythm.pages_today', 0)
            ->where('dashboard.library_count', 0)
            ->where('dashboard.notes_count', 0)
            ->where('dashboard.continue', null)
            ->where('dashboard.urls.library', route('library.index'))
            ->where('dashboard.urls.notes', route('notes.index'))
            ->where('dashboard.urls.medals', route('library.medals'))
            ->where('dashboard.urls.profile', route('profile.edit')));
    }

    public function test_a_reader_sees_only_their_own_library_notes_and_progress(): void
    {
        $reader = User::factory()->create();
        $other = User::factory()->create();
        $ebook = Ebook::factory()->published()->create([
            'page_count' => 10,
            'cover_path' => 'capas/leitura.png',
        ]);

        Purchase::factory()->for($reader, 'user')->for($ebook)->approved()->create();
        Favorite::factory()->for($reader, 'user')->for($ebook)->create();
        Note::factory()->for($reader, 'user')->create();
        ReadingProgress::factory()->for($reader, 'user')->for($ebook)->atPage(3)->create();

        Purchase::factory()->for($other, 'user')->create();
        Favorite::factory()->for($other, 'user')->create();
        Note::factory()->for($other, 'user')->create();
        ReadingProgress::factory()->for($other, 'user')->atPage(9)->create();

        $this->actingAs($reader)
            ->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard')
                ->where('dashboard.library_count', 1)
                ->where('dashboard.notes_count', 1)
                ->where('dashboard.continue.title', $ebook->title)
                ->where('dashboard.continue.page', 3)
                ->where('dashboard.continue.total', 10)
                ->where('dashboard.continue.url', route('leitor.show', [$ebook, 3]))
                ->where(
                    'dashboard.continue.cover_url',
                    Storage::disk(Ebook::COVER_DISK)->url($ebook->cover_path),
                ));
    }

    public function test_a_completed_ebook_is_not_offered_as_continue_reading(): void
    {
        $reader = User::factory()->create();
        $ebook = Ebook::factory()->published()->create(['page_count' => 10]);

        ReadingProgress::factory()
            ->for($reader, 'user')
            ->for($ebook)
            ->atPage(10)
            ->completed()
            ->create();

        $this->actingAs($reader)
            ->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('dashboard.continue', null));
    }

    public function test_continue_reading_prefers_the_most_recent_progress(): void
    {
        $reader = User::factory()->create();
        $older = Ebook::factory()->published()->create([
            'title' => 'Leitura antiga',
            'page_count' => 10,
        ]);
        $newest = Ebook::factory()->published()->create([
            'title' => 'Leitura recente',
            'page_count' => 10,
        ]);

        ReadingProgress::factory()
            ->for($reader, 'user')
            ->for($older)
            ->atPage(4)
            ->create(['updated_at' => now()->subDays(3)]);
        ReadingProgress::factory()
            ->for($reader, 'user')
            ->for($newest)
            ->atPage(7)
            ->create(['updated_at' => now()]);

        $this->actingAs($reader)
            ->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('dashboard.continue.title', 'Leitura recente')
                ->where('dashboard.continue.page', 7));
    }

    public function test_continue_reading_ignores_unpublished_ebooks(): void
    {
        $reader = User::factory()->create();
        $draft = Ebook::factory()->published()->create([
            'title' => 'Livro retirado',
            'page_count' => 10,
            'status' => EbookStatus::Rascunho,
        ]);
        $published = Ebook::factory()->published()->create([
            'title' => 'Livro disponível',
            'page_count' => 10,
        ]);

        ReadingProgress::factory()
            ->for($reader, 'user')
            ->for($draft)
            ->atPage(8)
            ->create(['updated_at' => now()]);
        ReadingProgress::factory()
            ->for($reader, 'user')
            ->for($published)
            ->atPage(2)
            ->create(['updated_at' => now()->subDay()]);

        $this->actingAs($reader)
            ->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('dashboard.continue.title', 'Livro disponível')
                ->where('dashboard.continue.page', 2));
    }

    public function test_staff_are_redirected_from_the_reader_dashboard_to_the_panel(): void
    {
        $admin = User::factory()->admin()->create();
        Ebook::factory()->published()->create();
        Note::factory()->for($admin, 'user')->create();

        $this->actingAs($admin)
            ->get('/dashboard')
            ->assertRedirect(route('filament.admin.pages.dashboard'));

        $this->actingAs(User::factory()->developer()->create())
            ->get('/dashboard')
            ->assertRedirect(route('filament.admin.pages.dashboard'));
    }

    public function test_a_guest_is_redirected_to_login(): void
    {
        $this->get('/dashboard')->assertRedirect(route('login'));
    }
}
