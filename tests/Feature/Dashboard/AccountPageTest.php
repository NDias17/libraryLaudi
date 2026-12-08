<?php

namespace Tests\Feature\Dashboard;

use App\Models\Ebook;
use App\Models\Favorite;
use App\Models\Note;
use App\Models\ReadingProgress;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AccountPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_reader_account_counts_only_published_favorites_and_own_notes(): void
    {
        $reader = User::factory()->create();
        $other = User::factory()->create();
        $published = Ebook::factory()->published()->create();
        $draft = Ebook::factory()->processing()->create();

        Favorite::factory()->create(['user_id' => $reader->id, 'ebook_id' => $published->id]);
        Favorite::factory()->create(['user_id' => $reader->id, 'ebook_id' => $draft->id]);
        Note::factory()->create(['user_id' => $reader->id, 'ebook_id' => $published->id]);
        Note::factory()->create(['user_id' => $other->id, 'ebook_id' => $published->id]);

        $this->actingAs($reader)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard')
                ->where('library.favorites_count', 1)
                ->where('library.continue_reading', null)
                ->where('notes_count', 1)
                ->where('urls.library', route('library.index'))
                ->where('urls.notes', route('notes.index'))
                ->where('urls.medals', route('library.medals'))
                ->where('urls.profile', route('profile.edit'))
            );
    }

    public function test_the_reader_account_continues_the_last_published_book(): void
    {
        $reader = User::factory()->create();
        $ebook = Ebook::factory()->published()->create(['title' => 'Livro em curso']);

        ReadingProgress::factory()->create([
            'user_id' => $reader->id,
            'ebook_id' => $ebook->id,
        ]);

        $this->actingAs($reader)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard')
                ->where('library.continue_reading.title', 'Livro em curso')
                ->has('library.continue_reading.progress.reader_url')
            );
    }

    public function test_staff_see_the_panel_link_and_no_reader_data(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard')
                ->where('rhythm', null)
                ->where('library', null)
                ->where('notes_count', null)
                ->where('urls.panel', url('/painel'))
            );
    }

    public function test_the_account_page_is_private_and_not_indexed(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));

        $this->actingAs(User::factory()->create())
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('content="noindex, nofollow"', false);
    }
}
