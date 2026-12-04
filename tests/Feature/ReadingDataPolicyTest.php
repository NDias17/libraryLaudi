<?php

namespace Tests\Feature;

use App\Models\Favorite;
use App\Models\Note;
use App\Models\ReadingProgress;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class ReadingDataPolicyTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_the_owner_can_view_or_change_a_note(): void
    {
        $reader = User::factory()->create();
        $otherReader = User::factory()->create();
        $note = Note::factory()->for($reader, 'user')->create();

        $this->assertTrue(Gate::forUser($reader)->allows('viewAny', Note::class));
        $this->assertTrue(Gate::forUser($reader)->allows('create', Note::class));
        $this->assertTrue(Gate::forUser($reader)->allows('view', $note));
        $this->assertTrue(Gate::forUser($reader)->allows('update', $note));
        $this->assertTrue(Gate::forUser($reader)->allows('delete', $note));

        $this->assertFalse(Gate::forUser($otherReader)->allows('view', $note));
        $this->assertFalse(Gate::forUser($otherReader)->allows('update', $note));
        $this->assertFalse(Gate::forUser($otherReader)->allows('delete', $note));
    }

    public function test_staff_cannot_list_or_open_a_reader_note(): void
    {
        $reader = User::factory()->create();
        $note = Note::factory()->for($reader, 'user')->create();

        foreach ([User::factory()->admin()->create(), User::factory()->developer()->create()] as $staff) {
            $this->assertFalse(Gate::forUser($staff)->allows('viewAny', Note::class));
            $this->assertFalse(Gate::forUser($staff)->allows('create', Note::class));
            $this->assertFalse(Gate::forUser($staff)->allows('view', $note));
            $this->assertFalse(Gate::forUser($staff)->allows('update', $note));
            $this->assertFalse(Gate::forUser($staff)->allows('delete', $note));
        }
    }

    public function test_only_the_owner_can_view_or_delete_a_favorite(): void
    {
        $reader = User::factory()->create();
        $otherReader = User::factory()->create();
        $favorite = Favorite::factory()->for($reader, 'user')->create();

        $this->assertTrue(Gate::forUser($reader)->allows('viewAny', Favorite::class));
        $this->assertTrue(Gate::forUser($reader)->allows('create', Favorite::class));
        $this->assertTrue(Gate::forUser($reader)->allows('view', $favorite));
        $this->assertTrue(Gate::forUser($reader)->allows('delete', $favorite));

        $this->assertFalse(Gate::forUser($otherReader)->allows('view', $favorite));
        $this->assertFalse(Gate::forUser($otherReader)->allows('delete', $favorite));
    }

    public function test_staff_cannot_view_a_reader_favorite(): void
    {
        $favorite = Favorite::factory()->create();

        foreach ([User::factory()->admin()->create(), User::factory()->developer()->create()] as $staff) {
            $this->assertFalse(Gate::forUser($staff)->allows('viewAny', Favorite::class));
            $this->assertFalse(Gate::forUser($staff)->allows('view', $favorite));
            $this->assertFalse(Gate::forUser($staff)->allows('delete', $favorite));
        }
    }

    public function test_only_the_owner_can_view_or_change_reading_progress(): void
    {
        $reader = User::factory()->create();
        $otherReader = User::factory()->create();
        $progress = ReadingProgress::factory()->for($reader, 'user')->create();

        $this->assertTrue(Gate::forUser($reader)->allows('viewAny', ReadingProgress::class));
        $this->assertTrue(Gate::forUser($reader)->allows('create', ReadingProgress::class));
        $this->assertTrue(Gate::forUser($reader)->allows('view', $progress));
        $this->assertTrue(Gate::forUser($reader)->allows('update', $progress));
        $this->assertTrue(Gate::forUser($reader)->allows('delete', $progress));

        $this->assertFalse(Gate::forUser($otherReader)->allows('view', $progress));
        $this->assertFalse(Gate::forUser($otherReader)->allows('update', $progress));
        $this->assertFalse(Gate::forUser($otherReader)->allows('delete', $progress));
    }

    public function test_staff_cannot_view_a_reader_progress(): void
    {
        $progress = ReadingProgress::factory()->create();

        foreach ([User::factory()->admin()->create(), User::factory()->developer()->create()] as $staff) {
            $this->assertFalse(Gate::forUser($staff)->allows('viewAny', ReadingProgress::class));
            $this->assertFalse(Gate::forUser($staff)->allows('view', $progress));
            $this->assertFalse(Gate::forUser($staff)->allows('update', $progress));
            $this->assertFalse(Gate::forUser($staff)->allows('delete', $progress));
        }
    }
}
