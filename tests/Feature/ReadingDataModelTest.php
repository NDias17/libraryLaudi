<?php

namespace Tests\Feature;

use App\Enums\NoteColor;
use App\Models\Ebook;
use App\Models\Favorite;
use App\Models\Note;
use App\Models\ReadingProgress;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReadingDataModelTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_note_belongs_to_a_reader_and_an_ebook(): void
    {
        $reader = User::factory()->create();
        $ebook = Ebook::factory()->published()->create();

        $note = Note::factory()
            ->for($reader, 'user')
            ->for($ebook, 'ebook')
            ->create();

        $this->assertTrue($note->user->is($reader));
        $this->assertTrue($note->ebook->is($ebook));
        $this->assertSame(1, $reader->notes()->count());
        $this->assertSame(1, $ebook->notes()->count());
    }

    public function test_notes_default_to_sand_and_persist_every_colour(): void
    {
        $this->assertSame(NoteColor::Sand, (new Note)->color);
        $this->assertCount(4, NoteColor::cases());
        $this->assertNotContains('clay', array_map(
            fn (NoteColor $color): string => $color->value,
            NoteColor::cases(),
        ));

        foreach (NoteColor::cases() as $color) {
            $note = Note::factory()->color($color)->create();

            $this->assertSame($color, $note->fresh()->color);
        }
    }

    public function test_a_note_position_is_stored_as_normalised_json(): void
    {
        $position = [
            ['x' => 0.12, 'y' => 0.24, 'width' => 0.46, 'height' => 0.05],
            ['x' => 0.12, 'y' => 0.30, 'width' => 0.20, 'height' => 0.05],
        ];

        $note = Note::factory()->create(['position' => $position]);

        $this->assertEquals($position, $note->fresh()->position);
    }

    public function test_a_note_without_a_selection_is_a_page_note(): void
    {
        $pageNote = Note::factory()->pageNote()->create();
        $selection = Note::factory()->selection()->create();

        $this->assertTrue($pageNote->isPageNote());
        $this->assertNull($pageNote->selected_text);
        $this->assertNull($pageNote->position);

        $this->assertFalse($selection->isPageNote());
        $this->assertNotNull($selection->selected_text);
        $this->assertNotEmpty($selection->position);
    }

    public function test_a_favorite_belongs_to_a_reader_and_an_ebook(): void
    {
        $reader = User::factory()->create();
        $ebook = Ebook::factory()->published()->create();

        $favorite = Favorite::factory()
            ->for($reader, 'user')
            ->for($ebook, 'ebook')
            ->create();

        $this->assertTrue($favorite->user->is($reader));
        $this->assertTrue($favorite->ebook->is($ebook));
        $this->assertSame(1, $reader->favorites()->count());
        $this->assertSame(1, $ebook->favorites()->count());
    }

    public function test_a_reader_cannot_favorite_the_same_ebook_twice(): void
    {
        $reader = User::factory()->create();
        $ebook = Ebook::factory()->published()->create();

        Favorite::factory()
            ->for($reader, 'user')
            ->for($ebook, 'ebook')
            ->create();

        $this->expectException(QueryException::class);

        Favorite::factory()
            ->for($reader, 'user')
            ->for($ebook, 'ebook')
            ->create();
    }

    public function test_reading_progress_belongs_to_a_reader_and_an_ebook(): void
    {
        $reader = User::factory()->create();
        $ebook = Ebook::factory()->published()->create();

        $progress = ReadingProgress::factory()
            ->for($reader, 'user')
            ->for($ebook, 'ebook')
            ->atPage(3)
            ->create();

        $this->assertTrue($progress->user->is($reader));
        $this->assertTrue($progress->ebook->is($ebook));
        $this->assertSame(3, $progress->last_page);
        $this->assertSame(1, $reader->readingProgresses()->count());
        $this->assertSame(1, $ebook->readingProgresses()->count());
    }

    public function test_a_reader_cannot_have_two_progress_rows_for_the_same_ebook(): void
    {
        $reader = User::factory()->create();
        $ebook = Ebook::factory()->published()->create();

        ReadingProgress::factory()
            ->for($reader, 'user')
            ->for($ebook, 'ebook')
            ->create();

        $this->expectException(QueryException::class);

        ReadingProgress::factory()
            ->for($reader, 'user')
            ->for($ebook, 'ebook')
            ->create();
    }

    public function test_progress_can_be_marked_completed_and_reopened(): void
    {
        $progress = ReadingProgress::factory()->atPage(10)->create();

        $this->assertFalse($progress->isCompleted());

        $progress->markCompleted();

        $this->assertTrue($progress->fresh()->isCompleted());
        $this->assertNotNull($progress->fresh()->completed_at);

        $progress->reopen();

        $this->assertFalse($progress->fresh()->isCompleted());
        $this->assertNull($progress->fresh()->completed_at);
    }

    public function test_deleting_a_reader_removes_their_reading_data(): void
    {
        $reader = User::factory()->create();
        $ebook = Ebook::factory()->published()->create();

        $note = Note::factory()->for($reader, 'user')->for($ebook, 'ebook')->create();
        $favorite = Favorite::factory()->for($reader, 'user')->for($ebook, 'ebook')->create();
        $progress = ReadingProgress::factory()->for($reader, 'user')->for($ebook, 'ebook')->create();

        $reader->delete();

        $this->assertDatabaseMissing('notes', ['id' => $note->id]);
        $this->assertDatabaseMissing('favorites', ['id' => $favorite->id]);
        $this->assertDatabaseMissing('reading_progress', ['id' => $progress->id]);
    }
}
