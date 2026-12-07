<?php

namespace Tests\Feature\Reading;

use App\Models\Ebook;
use App\Models\EbookPage;
use App\Models\Medal;
use App\Models\PageRead;
use App\Models\Streak;
use App\Models\User;
use App\Models\UserMedal;
use Database\Seeders\MedalSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class RhythmUiTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_private_library_receives_the_readers_rhythm(): void
    {
        $this->seed(MedalSeeder::class);
        $reader = User::factory()->create();
        $streakMedal = Medal::query()->where('code', 'streak_5')->firstOrFail();

        Streak::factory()->for($reader, 'user')->active(7, 12)->create();
        PageRead::factory()->for($reader, 'user')->atPage(1)->create();
        PageRead::factory()->for($reader, 'user')->atPage(2)->create();
        PageRead::factory()->for($reader, 'user')->atPage(3)->create();
        UserMedal::factory()->for($reader, 'user')->for($streakMedal, 'medal')->create();

        $this->actingAs($reader)
            ->get(route('library.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Library/Index')
                ->where('rhythm.current_streak', 7)
                ->where('rhythm.longest_streak', 12)
                ->where('rhythm.pages_today', 3)
                ->where('rhythm.total_medals', 10)
                ->where('rhythm.earned_count', 1)
                ->where('medals_url', route('library.medals'))
                ->has('rhythm.medals', 10)
                ->where('rhythm.medals.0.code', 'volume_first_page')
                ->where('rhythm.medals.1.code', 'streak_5')
            );
    }

    public function test_the_dashboard_shows_the_rhythm_only_for_readers(): void
    {
        $reader = User::factory()->create();
        $admin = User::factory()->admin()->create();

        $this->actingAs($reader)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard')
                ->where('rhythm.current_streak', 0)
                ->where('rhythm.earned_count', 0)
            );

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard')
                ->where('rhythm', null)
            );
    }

    public function test_the_medal_shelf_lists_only_the_readers_medals(): void
    {
        $this->seed(MedalSeeder::class);
        $reader = User::factory()->create();
        $other = User::factory()->create();
        $streakMedal = Medal::query()->where('code', 'streak_5')->firstOrFail();

        UserMedal::factory()->for($reader, 'user')->for($streakMedal, 'medal')->create();
        UserMedal::factory()->for($other, 'user')->for($streakMedal, 'medal')->create();

        $this->actingAs($reader)
            ->get(route('library.medals'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Medals/Index')
                ->where('rhythm.earned_count', 1)
                ->where('rhythm.total_medals', 10)
                ->has('rhythm.medals', 10)
            );
    }

    public function test_guests_cannot_open_the_medal_shelf(): void
    {
        $this->get(route('library.medals'))
            ->assertRedirect(route('login'));
    }

    public function test_the_reader_receives_its_rhythm_and_page_read_urls(): void
    {
        $reader = User::factory()->create();
        $ebook = Ebook::factory()->published()->create();
        EbookPage::factory()->for($ebook, 'ebook')->number(1)->create();

        $this->actingAs($reader)
            ->get(route('leitor.show', $ebook))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Reader/Show')
                ->where('rhythm.current_streak', 0)
                ->where('secondsPerPage', 5)
                ->where('pageVisibleUrlTemplate', route('leitor.paginas.visivel', [$ebook, '__page__']))
                ->where('pageReadUrlTemplate', route('leitor.paginas.lida', [$ebook, '__page__']))
                ->where('medalsUrl', route('library.medals'))
            );
    }
}
