<?php

namespace Tests\Feature\Notes;

use App\Enums\NoteColor;
use App\Models\Note;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class NoteColorMigrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_legacy_clay_notes_are_normalized_to_sand(): void
    {
        $note = Note::factory()->create(['color' => NoteColor::Sand]);

        DB::table('notes')
            ->where('id', $note->id)
            ->update(['color' => 'clay']);

        $migration = require database_path(
            'migrations/2026_12_06_000001_normalize_note_colors.php',
        );
        $migration->up();

        $this->assertDatabaseHas('notes', [
            'id' => $note->id,
            'color' => NoteColor::Sand->value,
        ]);
    }
}
