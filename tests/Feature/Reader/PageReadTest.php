<?php

namespace Tests\Feature\Reader;

use App\Models\Ebook;
use App\Models\EbookPage;
use App\Models\PageRead;
use App\Models\Purchase;
use App\Models\Streak;
use App\Models\User;
use App\Services\Reading\ReadingSession;
use Carbon\CarbonImmutable;
use Database\Seeders\MedalSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class PageReadTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();

        config([
            'reading.pages_per_day' => 1,
            'reading.seconds_per_page' => 1,
            'reading.weekly_grace_enabled' => true,
        ]);
    }

    private function ebookWithPages(int $pageCount = 10, int $previewPages = 10): Ebook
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

    private function mark(
        User $user,
        Ebook $ebook,
        int $page,
        int $advanceSeconds = 2,
    ): TestResponse {
        $sessions = app(ReadingSession::class);

        if ($advanceSeconds > 0) {
            $sessions->markVisible($user, $ebook, $page, CarbonImmutable::now());
            $this->travel($advanceSeconds)->seconds();
        } else {
            $sessions->markVisible(
                $user,
                $ebook,
                $page,
                CarbonImmutable::now()->subSeconds(config('reading.seconds_per_page')),
            );
        }

        return $this->actingAs($user)->postJson(
            route('leitor.paginas.lida', [$ebook, $page]),
        );
    }

    public function test_a_guest_cannot_mark_a_page_as_read(): void
    {
        $ebook = $this->ebookWithPages();

        $this->postJson(route('leitor.paginas.lida', [$ebook, 1]))
            ->assertUnauthorized();

        $this->assertDatabaseCount('page_reads', 0);
    }

    public function test_a_reader_marks_a_preview_page_and_receives_the_rhythm_state(): void
    {
        config(['reading.pages_per_day' => 5]);

        $reader = User::factory()->create();
        $ebook = $this->ebookWithPages(pageCount: 3, previewPages: 1);

        $this->mark($reader, $ebook, 1)
            ->assertOk()
            ->assertJsonPath('pages_today', 1)
            ->assertJsonPath('pages_target', 5)
            ->assertJsonPath('today_counts', false)
            ->assertJsonPath('current_streak', 0)
            ->assertJsonPath('longest_streak', 0)
            ->assertJsonPath('grace.available', true)
            ->assertJsonPath('grace.used_week', null)
            ->assertJsonPath('new_medals', [])
            ->assertJsonPath('counted', true);

        $this->assertTrue(
            PageRead::query()
                ->where('user_id', $reader->id)
                ->where('ebook_id', $ebook->id)
                ->where('page', 1)
                ->whereDate('day', PageRead::dayFor(now())->toDateString())
                ->exists(),
        );
    }

    public function test_the_first_page_returns_the_new_volume_medal(): void
    {
        $this->seed(MedalSeeder::class);

        $reader = User::factory()->create();
        $ebook = $this->ebookWithPages();

        $this->mark($reader, $ebook, 1)
            ->assertOk()
            ->assertJsonPath('new_medals.0.code', 'volume_first_page');

        $this->mark($reader, $ebook, 2)
            ->assertOk()
            ->assertJsonPath('new_medals', []);
    }

    public function test_a_sequence_medal_is_returned_when_the_day_counts(): void
    {
        $this->seed(MedalSeeder::class);
        config(['reading.pages_per_day' => 1]);

        $reader = User::factory()->create();
        Streak::factory()->for($reader, 'user')->create([
            'current_streak' => 4,
            'longest_streak' => 4,
            'last_read_day' => now()->subDay()->toDateString(),
        ]);
        $ebook = $this->ebookWithPages();

        $response = $this->mark($reader, $ebook, 1)
            ->assertOk()
            ->assertJsonPath('current_streak', 5);

        $codes = array_column($response->json('new_medals'), 'code');

        $this->assertContains('streak_5', $codes);
        $this->assertContains('volume_first_page', $codes);
    }

    public function test_the_same_page_only_counts_once_per_day(): void
    {
        config(['reading.pages_per_day' => 5]);

        $reader = User::factory()->create();
        $ebook = $this->ebookWithPages();

        $this->mark($reader, $ebook, 1);
        $this->mark($reader, $ebook, 1)
            ->assertOk()
            ->assertJsonPath('pages_today', 1)
            ->assertJsonPath('counted', false);

        $this->assertDatabaseCount('page_reads', 1);
    }

    public function test_the_day_starts_counting_when_the_page_target_is_reached(): void
    {
        config(['reading.pages_per_day' => 2]);

        $reader = User::factory()->create();
        $ebook = $this->ebookWithPages();

        $this->mark($reader, $ebook, 1)
            ->assertJsonPath('today_counts', false)
            ->assertJsonPath('current_streak', 0);

        $this->mark($reader, $ebook, 2)
            ->assertJsonPath('pages_today', 2)
            ->assertJsonPath('today_counts', true)
            ->assertJsonPath('current_streak', 1)
            ->assertJsonPath('longest_streak', 1);

        $this->assertDatabaseHas('streaks', [
            'user_id' => $reader->id,
            'current_streak' => 1,
            'longest_streak' => 1,
        ]);
    }

    public function test_consecutive_days_advance_the_streak(): void
    {
        $reader = User::factory()->create();
        $ebook = $this->ebookWithPages();

        $this->travelTo(Carbon::parse('2026-12-07 09:00:00', 'UTC'));
        $this->mark($reader, $ebook, 1, advanceSeconds: 0)
            ->assertJsonPath('current_streak', 1);

        $this->travelTo(Carbon::parse('2026-12-08 09:00:00', 'UTC'));
        $this->mark($reader, $ebook, 1, advanceSeconds: 0)
            ->assertJsonPath('current_streak', 2)
            ->assertJsonPath('longest_streak', 2);
    }

    public function test_a_two_day_gap_is_covered_by_the_weekly_grace(): void
    {
        $reader = User::factory()->create();
        $ebook = $this->ebookWithPages();

        $this->travelTo(Carbon::parse('2026-12-07 09:00:00', 'UTC'));
        $this->mark($reader, $ebook, 1, advanceSeconds: 0);

        $this->travelTo(Carbon::parse('2026-12-09 09:00:00', 'UTC'));
        $this->mark($reader, $ebook, 1, advanceSeconds: 0)
            ->assertJsonPath('current_streak', 2)
            ->assertJsonPath('longest_streak', 2)
            ->assertJsonPath('grace.available', false)
            ->assertJsonPath('grace.used_week', '2026-12-08');

        $this->assertSame(
            '2026-12-08',
            Streak::query()->where('user_id', $reader->id)->first()?->last_grace_day?->toDateString(),
        );
    }

    public function test_without_grace_a_two_day_gap_restarts_the_streak(): void
    {
        config(['reading.weekly_grace_enabled' => false]);

        $reader = User::factory()->create();
        $ebook = $this->ebookWithPages();

        $this->travelTo(Carbon::parse('2026-12-07 09:00:00', 'UTC'));
        $this->mark($reader, $ebook, 1, advanceSeconds: 0);

        $this->travelTo(Carbon::parse('2026-12-09 09:00:00', 'UTC'));
        $this->mark($reader, $ebook, 1, advanceSeconds: 0)
            ->assertJsonPath('current_streak', 1)
            ->assertJsonPath('grace.available', false)
            ->assertJsonPath('grace.used_week', null);

        $this->assertDatabaseHas('streaks', [
            'user_id' => $reader->id,
            'last_grace_day' => null,
        ]);
    }

    public function test_a_gap_of_three_days_restarts_without_consuming_grace(): void
    {
        $reader = User::factory()->create();
        $ebook = $this->ebookWithPages();

        $this->travelTo(Carbon::parse('2026-12-07 09:00:00', 'UTC'));
        $this->mark($reader, $ebook, 1, advanceSeconds: 0);

        $this->travelTo(Carbon::parse('2026-12-10 09:00:00', 'UTC'));
        $this->mark($reader, $ebook, 1, advanceSeconds: 0)
            ->assertJsonPath('current_streak', 1)
            ->assertJsonPath('grace.used_week', null);

        $this->assertDatabaseHas('streaks', [
            'user_id' => $reader->id,
            'last_grace_day' => null,
        ]);
    }

    public function test_grace_is_only_used_once_per_week(): void
    {
        $reader = User::factory()->create();
        $ebook = $this->ebookWithPages();

        $this->travelTo(Carbon::parse('2026-12-07 09:00:00', 'UTC'));
        $this->mark($reader, $ebook, 1, advanceSeconds: 0);

        $this->travelTo(Carbon::parse('2026-12-09 09:00:00', 'UTC'));
        $this->mark($reader, $ebook, 1, advanceSeconds: 0)
            ->assertJsonPath('current_streak', 2);

        $this->travelTo(Carbon::parse('2026-12-11 09:00:00', 'UTC'));
        $this->mark($reader, $ebook, 1, advanceSeconds: 0)
            ->assertJsonPath('current_streak', 1)
            ->assertJsonPath('grace.used_week', '2026-12-08');
    }

    public function test_grace_is_available_again_in_the_next_week(): void
    {
        $reader = User::factory()->create();
        $ebook = $this->ebookWithPages();

        $this->travelTo(Carbon::parse('2026-12-07 09:00:00', 'UTC'));
        $this->mark($reader, $ebook, 1, advanceSeconds: 0);

        $this->travelTo(Carbon::parse('2026-12-09 09:00:00', 'UTC'));
        $this->mark($reader, $ebook, 1, advanceSeconds: 0)
            ->assertJsonPath('grace.used_week', '2026-12-08');

        $this->travelTo(Carbon::parse('2026-12-14 09:00:00', 'UTC'));
        $this->mark($reader, $ebook, 1, advanceSeconds: 0)
            ->assertJsonPath('grace.available', true)
            ->assertJsonPath('grace.used_week', null);
    }

    public function test_the_luanda_midnight_starts_a_new_reading_day(): void
    {
        $reader = User::factory()->create();
        $ebook = $this->ebookWithPages();

        $this->travelTo(Carbon::parse('2026-12-06 22:59:50', 'UTC'));
        $this->mark($reader, $ebook, 1, advanceSeconds: 0);

        $this->travelTo(Carbon::parse('2026-12-06 23:00:10', 'UTC'));
        $this->mark($reader, $ebook, 1, advanceSeconds: 0)
            ->assertJsonPath('current_streak', 2);

        $this->assertTrue(PageRead::query()->whereDate('day', '2026-12-06')->exists());
        $this->assertTrue(PageRead::query()->whereDate('day', '2026-12-07')->exists());
        $this->assertDatabaseCount('page_reads', 2);
    }

    public function test_reads_too_close_together_are_ignored(): void
    {
        config(['reading.pages_per_day' => 5, 'reading.seconds_per_page' => 5]);

        $reader = User::factory()->create();
        $ebook = $this->ebookWithPages();

        $this->mark($reader, $ebook, 1, advanceSeconds: 0);

        $this->mark($reader, $ebook, 2, advanceSeconds: 1)
            ->assertOk()
            ->assertJsonPath('pages_today', 1)
            ->assertJsonPath('counted', false);

        $this->assertDatabaseCount('page_reads', 1);

        $this->mark($reader, $ebook, 2, advanceSeconds: 5)
            ->assertJsonPath('pages_today', 2);

        $this->assertDatabaseCount('page_reads', 2);
    }

    public function test_a_page_without_an_open_marker_is_ignored(): void
    {
        config(['reading.seconds_per_page' => 5]);

        $reader = User::factory()->create();
        $ebook = $this->ebookWithPages();

        $this->actingAs($reader)
            ->postJson(route('leitor.paginas.lida', [$ebook, 1]))
            ->assertOk()
            ->assertJsonPath('pages_today', 0)
            ->assertJsonPath('counted', false);

        $this->assertDatabaseCount('page_reads', 0);
    }

    public function test_a_page_only_counts_after_its_own_visibility_time(): void
    {
        config(['reading.seconds_per_page' => 5]);

        $reader = User::factory()->create();
        $ebook = $this->ebookWithPages();

        app(ReadingSession::class)->markVisible($reader, $ebook, 1, CarbonImmutable::now());

        $this->actingAs($reader)
            ->postJson(route('leitor.paginas.lida', [$ebook, 1]))
            ->assertOk()
            ->assertJsonPath('pages_today', 0);

        $this->assertDatabaseCount('page_reads', 0);

        $this->travel(5)->seconds();

        $this->actingAs($reader)
            ->postJson(route('leitor.paginas.lida', [$ebook, 1]))
            ->assertOk()
            ->assertJsonPath('pages_today', 1);

        $this->assertDatabaseCount('page_reads', 1);
    }

    public function test_the_visibility_endpoint_starts_the_page_clock(): void
    {
        config(['reading.seconds_per_page' => 5]);

        $reader = User::factory()->create();
        $ebook = $this->ebookWithPages(pageCount: 1, previewPages: 1);

        $this->actingAs($reader)
            ->postJson(route('leitor.paginas.visivel', [$ebook, 1]))
            ->assertNoContent();

        $this->actingAs($reader)
            ->postJson(route('leitor.paginas.lida', [$ebook, 1]))
            ->assertOk()
            ->assertJsonPath('pages_today', 0);

        $this->assertDatabaseCount('page_reads', 0);

        $this->travel(5)->seconds();

        $this->actingAs($reader)
            ->postJson(route('leitor.paginas.lida', [$ebook, 1]))
            ->assertOk()
            ->assertJsonPath('pages_today', 1);

        $this->assertDatabaseCount('page_reads', 1);
    }

    public function test_the_visibility_endpoint_respects_the_page_access(): void
    {
        $reader = User::factory()->create();
        $ebook = $this->ebookWithPages(pageCount: 2, previewPages: 1);

        $this->actingAs($reader)
            ->postJson(route('leitor.paginas.visivel', [$ebook, 2]))
            ->assertForbidden();
    }

    public function test_the_interval_is_applied_when_a_read_is_already_persisted(): void
    {
        config(['reading.pages_per_day' => 5, 'reading.seconds_per_page' => 5]);

        $reader = User::factory()->create();
        $ebook = $this->ebookWithPages();

        $previous = PageRead::factory()
            ->for($reader, 'user')
            ->for($ebook, 'ebook')
            ->atPage(1)
            ->onDay(PageRead::dayFor(now())->toDateString())
            ->create();

        $previous->forceFill(['created_at' => now()->subSeconds(2)])->save();

        $this->mark($reader, $ebook, 2, advanceSeconds: 0)
            ->assertOk()
            ->assertJsonPath('pages_today', 1);

        $this->assertDatabaseCount('page_reads', 1);

        $this->travel(4)->seconds();

        $this->mark($reader, $ebook, 2, advanceSeconds: 0)
            ->assertOk()
            ->assertJsonPath('pages_today', 2);

        $this->assertDatabaseCount('page_reads', 2);
    }

    public function test_a_page_beyond_the_preview_requires_an_approved_purchase(): void
    {
        $reader = User::factory()->create();
        $ebook = $this->ebookWithPages(pageCount: 3, previewPages: 1);

        $this->mark($reader, $ebook, 2)->assertForbidden();
        $this->assertDatabaseCount('page_reads', 0);

        $this->approve($reader, $ebook);

        $this->mark($reader, $ebook, 2)->assertOk();
        $this->assertDatabaseCount('page_reads', 1);
    }

    public function test_a_missing_page_returns_not_found(): void
    {
        $reader = User::factory()->create();
        $ebook = $this->ebookWithPages(pageCount: 2);

        $this->mark($reader, $ebook, 3)->assertNotFound();
    }

    public function test_a_draft_ebook_cannot_be_marked(): void
    {
        $reader = User::factory()->create();
        $ebook = Ebook::factory()->create(['preview_pages' => 2]);
        EbookPage::factory()->for($ebook)->number(1)->create();

        $this->mark($reader, $ebook, 1)->assertNotFound();
    }

    public function test_each_reader_has_their_own_streak(): void
    {
        $first = User::factory()->create();
        $second = User::factory()->create();
        $ebook = $this->ebookWithPages();

        $this->mark($first, $ebook, 1);
        $this->mark($second, $ebook, 1);

        $this->assertSame(1, Streak::query()->where('user_id', $first->id)->value('current_streak'));
        $this->assertSame(1, Streak::query()->where('user_id', $second->id)->value('current_streak'));
        $this->assertDatabaseCount('streaks', 2);
    }

    public function test_staff_cannot_mark_pages_as_read(): void
    {
        $ebook = $this->ebookWithPages();

        foreach ([User::factory()->admin()->create(), User::factory()->developer()->create()] as $staff) {
            $this->mark($staff, $ebook, 1)->assertForbidden();
        }

        $this->assertDatabaseCount('page_reads', 0);
    }
}
