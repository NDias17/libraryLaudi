<?php

namespace Tests\Feature;

use App\Models\PageRead;
use App\Models\Streak;
use App\Models\User;
use App\Models\UserMedal;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class StreakDataPolicyTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_the_owner_can_view_a_page_read(): void
    {
        $reader = User::factory()->create();
        $otherReader = User::factory()->create();
        $pageRead = PageRead::factory()->for($reader, 'user')->create();

        $this->assertTrue(Gate::forUser($reader)->allows('create', PageRead::class));
        $this->assertTrue(Gate::forUser($reader)->allows('view', $pageRead));
        $this->assertFalse(Gate::forUser($reader)->allows('viewAny', PageRead::class));
        $this->assertFalse(Gate::forUser($reader)->allows('update', $pageRead));
        $this->assertFalse(Gate::forUser($reader)->allows('delete', $pageRead));

        $this->assertFalse(Gate::forUser($otherReader)->allows('view', $pageRead));
        $this->assertFalse(Gate::forUser($otherReader)->allows('delete', $pageRead));
    }

    public function test_only_the_owner_can_view_a_streak(): void
    {
        $reader = User::factory()->create();
        $otherReader = User::factory()->create();
        $streak = Streak::factory()->for($reader, 'user')->active(7)->create();

        $this->assertTrue(Gate::forUser($reader)->allows('view', $streak));
        $this->assertFalse(Gate::forUser($reader)->allows('viewAny', Streak::class));
        $this->assertFalse(Gate::forUser($reader)->allows('update', $streak));

        $this->assertFalse(Gate::forUser($otherReader)->allows('view', $streak));
        $this->assertFalse(Gate::forUser($otherReader)->allows('update', $streak));
    }

    public function test_only_the_owner_can_view_an_earned_medal(): void
    {
        $reader = User::factory()->create();
        $otherReader = User::factory()->create();
        $userMedal = UserMedal::factory()->for($reader, 'user')->create();

        $this->assertTrue(Gate::forUser($reader)->allows('viewAny', UserMedal::class));
        $this->assertTrue(Gate::forUser($reader)->allows('view', $userMedal));

        $this->assertFalse(Gate::forUser($reader)->allows('create', UserMedal::class));
        $this->assertFalse(Gate::forUser($reader)->allows('update', $userMedal));
        $this->assertFalse(Gate::forUser($reader)->allows('delete', $userMedal));

        $this->assertFalse(Gate::forUser($otherReader)->allows('view', $userMedal));
    }

    public function test_a_reader_only_lists_their_own_medals_through_the_relationship(): void
    {
        $reader = User::factory()->create();
        $otherReader = User::factory()->create();

        $own = UserMedal::factory()->for($reader, 'user')->create();
        $other = UserMedal::factory()->for($otherReader, 'user')->create();

        $this->assertSame([$own->id], $reader->userMedals()->pluck('id')->all());
        $this->assertSame([$own->medal_id], $reader->medals()->pluck('medals.id')->all());
        $this->assertNotContains($other->id, $reader->userMedals()->pluck('id')->all());
    }

    public function test_staff_cannot_list_or_open_reader_reading_data(): void
    {
        $pageRead = PageRead::factory()->create();
        $streak = Streak::factory()->create();
        $userMedal = UserMedal::factory()->create();

        foreach ([User::factory()->admin()->create(), User::factory()->developer()->create()] as $staff) {
            $this->assertFalse(Gate::forUser($staff)->allows('viewAny', PageRead::class));
            $this->assertFalse(Gate::forUser($staff)->allows('create', PageRead::class));
            $this->assertFalse(Gate::forUser($staff)->allows('view', $pageRead));
            $this->assertFalse(Gate::forUser($staff)->allows('delete', $pageRead));

            $this->assertFalse(Gate::forUser($staff)->allows('viewAny', Streak::class));
            $this->assertFalse(Gate::forUser($staff)->allows('view', $streak));
            $this->assertFalse(Gate::forUser($staff)->allows('update', $streak));

            $this->assertFalse(Gate::forUser($staff)->allows('viewAny', UserMedal::class));
            $this->assertFalse(Gate::forUser($staff)->allows('view', $userMedal));
        }
    }
}
