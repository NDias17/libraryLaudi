<?php

namespace Tests\Feature\Reading;

use App\Models\Ebook;
use App\Models\Medal;
use App\Models\PageRead;
use App\Models\ReadingProgress;
use App\Models\Streak;
use App\Models\User;
use App\Services\Reading\MedalAwarder;
use Database\Seeders\MedalSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MedalAwardTest extends TestCase
{
    use RefreshDatabase;

    private MedalAwarder $awarder;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(MedalSeeder::class);
        $this->awarder = app(MedalAwarder::class);
    }

    public function test_the_first_page_awards_the_volume_medal_once(): void
    {
        $reader = User::factory()->create();
        PageRead::factory()->for($reader, 'user')->atPage(1)->create();

        $first = $this->awarder->award($reader, false);

        $this->assertSame(['volume_first_page'], array_column($first, 'code'));
        $this->assertSame([], $this->awarder->award($reader, false));
        $this->assertSame(
            ['volume_first_page'],
            $this->medalCodes($reader),
        );
    }

    public function test_sequence_thresholds_are_awarded_in_order_and_only_once(): void
    {
        $reader = User::factory()->create();
        Streak::factory()->for($reader, 'user')->active(12, 12)->create();

        $first = $this->awarder->award($reader, true);

        $this->assertSame(['streak_5', 'streak_10'], array_column($first, 'code'));
        $this->assertSame([], $this->awarder->award($reader, true));
    }

    public function test_volume_thresholds_are_awarded_from_the_total_page_reads(): void
    {
        $reader = User::factory()->create();
        $ebook = Ebook::factory()->published()->create();

        for ($page = 1; $page <= 100; $page++) {
            PageRead::factory()
                ->for($reader, 'user')
                ->for($ebook, 'ebook')
                ->atPage($page)
                ->onDay('2026-12-07')
                ->create();
        }

        $awarded = $this->awarder->award($reader, false);
        $codes = array_column($awarded, 'code');

        $this->assertContains('volume_first_page', $codes);
        $this->assertContains('volume_100_pages', $codes);
        $this->assertNotContains('volume_500_pages', $codes);
    }

    public function test_completing_a_book_awards_the_first_book_medal(): void
    {
        $reader = User::factory()->create();
        $ebook = Ebook::factory()->published()->create();

        ReadingProgress::factory()
            ->for($reader, 'user')
            ->for($ebook, 'ebook')
            ->completed()
            ->create();

        $this->assertContains('volume_first_book', $this->medalCodes($reader));

        // Guardar outra vez não duplica a medalha.
        ReadingProgress::query()->where('user_id', $reader->id)->firstOrFail()->save();

        $this->assertSame(1, $reader->userMedals()->count());
    }

    public function test_changing_a_threshold_does_not_remove_or_reassign_old_medals(): void
    {
        $reader = User::factory()->create();
        Streak::factory()->for($reader, 'user')->active(5, 5)->create();

        $this->awarder->award($reader, true);

        Medal::query()->where('code', 'streak_5')->update(['threshold' => 50]);

        $this->assertContains('streak_5', $this->medalCodes($reader));
        $this->assertSame([], $this->awarder->award($reader, true));
    }

    public function test_without_a_medal_catalogue_nothing_is_awarded(): void
    {
        Medal::query()->delete();

        $reader = User::factory()->create();
        PageRead::factory()->for($reader, 'user')->create();

        $this->assertSame([], $this->awarder->award($reader, false));
    }

    /**
     * @return array<int, string>
     */
    private function medalCodes(User $reader): array
    {
        return $reader->userMedals()
            ->with('medal')
            ->get()
            ->map(fn ($userMedal): string => $userMedal->medal->code)
            ->all();
    }
}
