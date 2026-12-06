<?php

namespace Tests\Feature;

use App\Enums\MedalType;
use App\Models\Ebook;
use App\Models\Medal;
use App\Models\PageRead;
use App\Models\Streak;
use App\Models\User;
use App\Models\UserMedal;
use Carbon\CarbonImmutable;
use Database\Seeders\MedalSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class StreakDataModelTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_page_read_belongs_to_a_reader_and_an_ebook(): void
    {
        $reader = User::factory()->create();
        $ebook = Ebook::factory()->published()->create();

        $pageRead = PageRead::factory()
            ->for($reader, 'user')
            ->for($ebook, 'ebook')
            ->atPage(12)
            ->onDay('2026-12-07')
            ->create();

        $this->assertTrue($pageRead->user->is($reader));
        $this->assertTrue($pageRead->ebook->is($ebook));
        $this->assertSame(12, $pageRead->page);
        $this->assertInstanceOf(Carbon::class, $pageRead->day);
        $this->assertSame('2026-12-07', $pageRead->day->toDateString());
        $this->assertSame(1, $reader->pageReads()->count());
        $this->assertSame(1, $ebook->pageReads()->count());
    }

    public function test_a_page_can_only_be_counted_once_per_day(): void
    {
        $reader = User::factory()->create();
        $ebook = Ebook::factory()->published()->create();
        $attributes = [
            'user_id' => $reader->id,
            'ebook_id' => $ebook->id,
            'page' => 12,
            'day' => '2026-12-07',
        ];

        PageRead::factory()->create($attributes);

        $this->expectException(QueryException::class);

        PageRead::factory()->create($attributes);
    }

    public function test_the_same_page_can_be_counted_on_another_day_or_in_another_ebook(): void
    {
        $reader = User::factory()->create();
        $ebook = Ebook::factory()->published()->create();
        $otherEbook = Ebook::factory()->published()->create();

        PageRead::factory()->for($reader, 'user')->for($ebook, 'ebook')->atPage(12)->onDay('2026-12-07')->create();
        PageRead::factory()->for($reader, 'user')->for($ebook, 'ebook')->atPage(12)->onDay('2026-12-08')->create();
        PageRead::factory()->for($reader, 'user')->for($ebook, 'ebook')->atPage(13)->onDay('2026-12-07')->create();
        PageRead::factory()->for($reader, 'user')->for($otherEbook, 'ebook')->atPage(12)->onDay('2026-12-07')->create();

        $this->assertSame(4, PageRead::query()->count());
    }

    public function test_the_reading_day_is_the_luanda_day(): void
    {
        $beforeMidnight = CarbonImmutable::parse('2026-12-06 22:59:59', 'UTC');
        $afterMidnight = CarbonImmutable::parse('2026-12-06 23:00:00', 'UTC');

        $this->assertSame('2026-12-06', PageRead::dayFor($beforeMidnight)->toDateString());
        $this->assertSame('2026-12-07', PageRead::dayFor($afterMidnight)->toDateString());
        $this->assertSame('Africa/Luanda', PageRead::dayFor($afterMidnight)->getTimezone()->getName());
        $this->assertSame('00:00:00', PageRead::dayFor($afterMidnight)->format('H:i:s'));
    }

    public function test_page_reads_can_be_filtered_by_day(): void
    {
        PageRead::factory()->onDay('2026-12-07')->create();
        PageRead::factory()->onDay('2026-12-08')->create();

        $this->assertSame(1, PageRead::forDay('2026-12-07')->count());
        $this->assertSame(0, PageRead::forDay('2026-12-09')->count());
    }

    public function test_a_streak_belongs_to_a_reader_and_starts_at_zero(): void
    {
        $reader = User::factory()->create();
        $streak = Streak::factory()
            ->for($reader, 'user')
            ->active(12, 23)
            ->usedGraceOn('2026-12-01')
            ->create();

        $this->assertTrue($streak->user->is($reader));
        $this->assertSame(12, $streak->current_streak);
        $this->assertSame(23, $streak->longest_streak);
        $this->assertSame('2026-12-01', $streak->last_grace_day?->toDateString());
        $this->assertNotNull($streak->last_read_day);
        $this->assertSame(1, $reader->streak()->count());

        $empty = new Streak;

        $this->assertSame(0, $empty->current_streak);
        $this->assertSame(0, $empty->longest_streak);
        $this->assertNull($empty->last_read_day);
    }

    public function test_a_reader_can_only_have_one_streak(): void
    {
        $reader = User::factory()->create();

        Streak::factory()->for($reader, 'user')->create();

        $this->expectException(QueryException::class);

        Streak::factory()->for($reader, 'user')->create();
    }

    public function test_a_medal_casts_its_type_and_threshold(): void
    {
        $medal = Medal::factory()->streak(10)->create();

        $this->assertSame(MedalType::Sequencia, $medal->type);
        $this->assertSame(10, $medal->threshold);
        $this->assertSame('streak_10', $medal->code);
        $this->assertSame('Dez dias', $medal->name);
        $this->assertSame(1, Medal::ofType(MedalType::Sequencia)->count());
        $this->assertSame(0, Medal::ofType(MedalType::Volume)->count());

        $firstPage = Medal::factory()->firstPage()->create();

        $this->assertSame(MedalType::Volume, $firstPage->type);
        $this->assertNull($firstPage->threshold);
    }

    public function test_medal_codes_are_unique(): void
    {
        Medal::factory()->create(['code' => 'streak_5']);

        $this->expectException(QueryException::class);

        Medal::factory()->create(['code' => 'streak_5']);
    }

    public function test_the_medal_catalogue_is_seeded_once(): void
    {
        $this->seed(MedalSeeder::class);
        $this->seed(MedalSeeder::class);

        $this->assertSame(10, Medal::query()->count());
        $this->assertSame(6, Medal::ofType(MedalType::Sequencia)->count());
        $this->assertSame(4, Medal::ofType(MedalType::Volume)->count());
        $this->assertDatabaseHas('medals', [
            'code' => 'streak_100',
            'name' => 'Cem dias',
            'threshold' => 100,
            'type' => MedalType::Sequencia->value,
        ]);
        $this->assertDatabaseHas('medals', [
            'code' => 'volume_first_page',
            'threshold' => null,
        ]);
        $this->assertDatabaseHas('medals', [
            'code' => 'volume_500_pages',
            'threshold' => 500,
        ]);
    }

    public function test_a_user_medal_belongs_to_a_reader_and_a_medal(): void
    {
        $reader = User::factory()->create();
        $medal = Medal::factory()->streak(5)->create();

        $userMedal = UserMedal::factory()
            ->for($reader, 'user')
            ->for($medal, 'medal')
            ->create(['earned_at' => '2026-12-05 10:00:00']);

        $this->assertTrue($userMedal->user->is($reader));
        $this->assertTrue($userMedal->medal->is($medal));
        $this->assertInstanceOf(Carbon::class, $userMedal->earned_at);
        $this->assertSame('2026-12-05 10:00:00', $userMedal->earned_at->toDateTimeString());
        $this->assertSame(1, $reader->userMedals()->count());
        $this->assertSame(1, $medal->userMedals()->count());

        $earned = $reader->medals()->first();

        $this->assertNotNull($earned);
        $this->assertTrue($earned->is($medal));
    }

    public function test_a_reader_can_only_earn_a_medal_once(): void
    {
        $reader = User::factory()->create();
        $medal = Medal::factory()->create();

        UserMedal::factory()->for($reader, 'user')->for($medal, 'medal')->create();

        $this->expectException(QueryException::class);

        UserMedal::factory()->for($reader, 'user')->for($medal, 'medal')->create();
    }

    public function test_deleting_a_reader_removes_their_reading_data(): void
    {
        $reader = User::factory()->create();
        $ebook = Ebook::factory()->published()->create();
        $medal = Medal::factory()->streak(5)->create();

        $pageRead = PageRead::factory()->for($reader, 'user')->for($ebook, 'ebook')->create();
        $streak = Streak::factory()->for($reader, 'user')->create();
        $userMedal = UserMedal::factory()->for($reader, 'user')->for($medal, 'medal')->create();

        $reader->delete();

        $this->assertDatabaseMissing('page_reads', ['id' => $pageRead->id]);
        $this->assertDatabaseMissing('streaks', ['id' => $streak->id]);
        $this->assertDatabaseMissing('user_medals', ['id' => $userMedal->id]);
    }

    public function test_deleting_an_ebook_removes_its_page_reads(): void
    {
        $ebook = Ebook::factory()->published()->create();
        $pageRead = PageRead::factory()->for($ebook, 'ebook')->create();

        $ebook->delete();

        $this->assertDatabaseMissing('page_reads', ['id' => $pageRead->id]);
    }

    public function test_a_medal_with_earned_readers_cannot_be_deleted(): void
    {
        $medal = Medal::factory()->streak(5)->create();
        UserMedal::factory()->for($medal, 'medal')->create();

        $this->expectException(QueryException::class);

        $medal->delete();
    }
}
