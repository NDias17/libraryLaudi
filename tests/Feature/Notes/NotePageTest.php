<?php

namespace Tests\Feature\Notes;

use App\Enums\NoteColor;
use App\Models\Ebook;
use App\Models\EbookPage;
use App\Models\Note;
use App\Models\Purchase;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class NotePageTest extends TestCase
{
    use RefreshDatabase;

    private function ebookWithPages(int $pageCount = 5, ?int $previewPages = null): Ebook
    {
        $ebook = Ebook::factory()->published()->create([
            'page_count' => $pageCount,
            'preview_pages' => $previewPages ?? $pageCount,
        ]);

        for ($number = 1; $number <= $pageCount; $number++) {
            EbookPage::factory()->for($ebook)->number($number)->create();
        }

        return $ebook;
    }

    public function test_guests_are_redirected_from_every_note_endpoint(): void
    {
        $note = Note::factory()->create();

        $this->get(route('notes.index'))->assertRedirect(route('login'));
        $this->post(route('notes.store'), [])->assertRedirect(route('login'));
        $this->patch(route('notes.update', $note), [])->assertRedirect(route('login'));
        $this->delete(route('notes.destroy', $note))->assertRedirect(route('login'));
    }

    public function test_the_list_only_contains_the_readers_notes_and_links_to_the_reader(): void
    {
        $reader = User::factory()->create();
        $otherReader = User::factory()->create();
        $ebook = $this->ebookWithPages();

        $note = Note::factory()
            ->for($reader, 'user')
            ->for($ebook, 'ebook')
            ->create([
                'page' => 2,
                'color' => NoteColor::Cocoa,
                'selected_text' => null,
                'position' => null,
                'body' => 'Uma nota de página.',
            ]);

        Note::factory()
            ->for($otherReader, 'user')
            ->for($ebook, 'ebook')
            ->create(['body' => 'Nota de outra pessoa.']);

        $this->actingAs($reader)
            ->get(route('notes.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Notes/Index')
                ->has('notes', 1)
                ->where('notes.0.id', $note->id)
                ->where('notes.0.page', 2)
                ->where('notes.0.color', 'cocoa')
                ->where('notes.0.color_label', 'Cacau')
                ->where('notes.0.body', 'Uma nota de página.')
                ->where('notes.0.ebook.slug', $ebook->slug)
                ->where('notes.0.ebook.title', $ebook->title)
                ->where('notes.0.reader_url', route('leitor.show', [$ebook, 2]))
                ->where('notes.0.update_url', route('notes.update', $note))
                ->where('notes.0.delete_url', route('notes.destroy', $note))
                ->has('books', 1)
                ->where('books.0.slug', $ebook->slug)
                ->where('books.0.title', $ebook->title)
                ->where('books.0.count', 1)
                ->has('colors', 4)
                ->where('colors.0.value', 'ivory')
                ->where('colors.1.value', 'sand')
                ->where('colors.2.value', 'cocoa')
                ->where('colors.3.value', 'espresso')
                ->where('filters.book', null)
                ->where('filters.color', null)
            );
    }

    public function test_the_list_filters_by_book_and_colour_together(): void
    {
        $reader = User::factory()->create();
        $firstBook = $this->ebookWithPages(3);
        $secondBook = $this->ebookWithPages(3);

        $matching = Note::factory()
            ->for($reader, 'user')
            ->for($firstBook, 'ebook')
            ->create(['page' => 1, 'color' => NoteColor::Cocoa]);

        Note::factory()
            ->for($reader, 'user')
            ->for($firstBook, 'ebook')
            ->create(['page' => 2, 'color' => NoteColor::Sand]);

        Note::factory()
            ->for($reader, 'user')
            ->for($secondBook, 'ebook')
            ->create(['page' => 1, 'color' => NoteColor::Cocoa]);

        $this->actingAs($reader)
            ->get(route('notes.index', [
                'book' => $firstBook->slug,
                'color' => 'cocoa',
            ]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('notes', 1)
                ->where('notes.0.id', $matching->id)
                ->where('filters.book', $firstBook->slug)
                ->where('filters.color', 'cocoa')
            );
    }

    public function test_a_legacy_clay_note_is_presented_as_sand(): void
    {
        $reader = User::factory()->create();
        $note = Note::factory()
            ->for($reader, 'user')
            ->create(['color' => NoteColor::Clay]);

        $this->actingAs($reader)
            ->get(route('notes.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('notes.0.id', $note->id)
                ->where('notes.0.color', 'sand')
                ->where('notes.0.color_label', 'Areia')
            );

        $this->actingAs($reader)
            ->get(route('notes.index', ['color' => 'sand']))
            ->assertInertia(fn (Assert $page) => $page
                ->has('notes', 1)
                ->where('notes.0.id', $note->id)
            );
    }

    public function test_a_reader_creates_a_page_note_for_their_own_account(): void
    {
        $reader = User::factory()->create();
        $ebook = $this->ebookWithPages();

        $this->actingAs($reader)
            ->post(route('notes.store'), [
                'ebook_id' => $ebook->id,
                'page' => 2,
                'color' => 'espresso',
                'body' => '  Guardar esta ideia.  ',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $note = Note::query()->sole();

        $this->assertSame($reader->id, $note->user_id);
        $this->assertSame($ebook->id, $note->ebook_id);
        $this->assertSame(2, $note->page);
        $this->assertSame(NoteColor::Espresso, $note->color);
        $this->assertSame('Guardar esta ideia.', $note->body);
        $this->assertNull($note->selected_text);
        $this->assertNull($note->position);
    }

    public function test_a_reader_cannot_note_a_paid_page_without_an_approved_purchase(): void
    {
        $reader = User::factory()->create();
        $ebook = $this->ebookWithPages(3, 1);

        $this->actingAs($reader)
            ->post(route('notes.store'), [
                'ebook_id' => $ebook->id,
                'page' => 2,
                'color' => 'sand',
                'body' => 'Página paga.',
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('notes', 0);
    }

    public function test_a_reader_with_an_approved_purchase_can_note_a_paid_page(): void
    {
        $reader = User::factory()->create();
        $ebook = $this->ebookWithPages(3, 1);

        Purchase::factory()
            ->approved()
            ->for($reader, 'user')
            ->for($ebook, 'ebook')
            ->create();

        $this->actingAs($reader)
            ->post(route('notes.store'), [
                'ebook_id' => $ebook->id,
                'page' => 2,
                'color' => 'cocoa',
                'body' => 'Página comprada.',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('notes', [
            'user_id' => $reader->id,
            'ebook_id' => $ebook->id,
            'page' => 2,
        ]);
    }

    public function test_a_page_note_requires_a_body_colour_and_an_existing_page(): void
    {
        $reader = User::factory()->create();
        $ebook = $this->ebookWithPages();

        $this->actingAs($reader)
            ->post(route('notes.store'), [
                'ebook_id' => $ebook->id,
                'page' => 2,
                'color' => 'clay',
            ])
            ->assertSessionHasErrors(['body', 'color']);

        $this->actingAs($reader)
            ->post(route('notes.store'), [
                'ebook_id' => $ebook->id,
                'page' => 99,
                'color' => 'sand',
                'body' => 'Página inexistente.',
            ])
            ->assertSessionHasErrors('page');

        $this->assertDatabaseCount('notes', 0);
    }

    public function test_a_draft_ebook_cannot_receive_notes(): void
    {
        $reader = User::factory()->create();
        $ebook = Ebook::factory()->create(['page_count' => 2]);
        EbookPage::factory()->for($ebook)->number(1)->create();

        $this->actingAs($reader)
            ->post(route('notes.store'), [
                'ebook_id' => $ebook->id,
                'page' => 1,
                'color' => 'sand',
                'body' => 'Rascunho.',
            ])
            ->assertSessionHasErrors('ebook_id');

        $this->assertDatabaseCount('notes', 0);
    }

    public function test_the_owner_edits_a_notes_colour_and_text(): void
    {
        $reader = User::factory()->create();
        $note = Note::factory()
            ->for($reader, 'user')
            ->create(['color' => NoteColor::Sand, 'body' => 'Antes.']);

        $this->actingAs($reader)
            ->patch(route('notes.update', $note), [
                'color' => 'ivory',
                'body' => '  Depois.  ',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $note->refresh();

        $this->assertSame(NoteColor::Ivory, $note->color);
        $this->assertSame('Depois.', $note->body);
    }

    public function test_another_reader_cannot_edit_or_delete_a_note(): void
    {
        $owner = User::factory()->create();
        $otherReader = User::factory()->create();
        $note = Note::factory()->for($owner, 'user')->create();

        $this->actingAs($otherReader)
            ->patch(route('notes.update', $note), ['body' => 'Alterada.'])
            ->assertForbidden();

        $this->actingAs($otherReader)
            ->delete(route('notes.destroy', $note))
            ->assertForbidden();

        $this->assertDatabaseHas('notes', ['id' => $note->id, 'body' => $note->body]);
    }

    public function test_the_owner_deletes_a_note(): void
    {
        $reader = User::factory()->create();
        $note = Note::factory()->for($reader, 'user')->create();

        $this->actingAs($reader)
            ->delete(route('notes.destroy', $note))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('notes', ['id' => $note->id]);
    }

    public function test_staff_cannot_list_or_change_reader_notes(): void
    {
        $owner = User::factory()->create();
        $note = Note::factory()->for($owner, 'user')->create();

        foreach ([
            User::factory()->admin()->create(),
            User::factory()->developer()->create(),
        ] as $staff) {
            $this->actingAs($staff)->get(route('notes.index'))->assertForbidden();
            $this->actingAs($staff)
                ->patch(route('notes.update', $note), ['body' => 'Painel.'])
                ->assertForbidden();
            $this->actingAs($staff)
                ->delete(route('notes.destroy', $note))
                ->assertForbidden();
        }

        $this->assertDatabaseHas('notes', ['id' => $note->id, 'body' => $note->body]);
    }

    public function test_the_reader_receives_only_their_notes_for_the_open_ebook(): void
    {
        $reader = User::factory()->create();
        $otherReader = User::factory()->create();
        $ebook = $this->ebookWithPages();
        $otherBook = $this->ebookWithPages();

        $note = Note::factory()
            ->for($reader, 'user')
            ->for($ebook, 'ebook')
            ->create(['page' => 2]);

        Note::factory()
            ->for($reader, 'user')
            ->for($otherBook, 'ebook')
            ->create(['page' => 1]);

        Note::factory()
            ->for($otherReader, 'user')
            ->for($ebook, 'ebook')
            ->create(['page' => 1]);

        $this->actingAs($reader)
            ->get(route('leitor.show', [$ebook, 2]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Reader/Show')
                ->has('notes', 1)
                ->where('notes.0.id', $note->id)
                ->where('notes.0.page', 2)
                ->where('notesUrl', route('notes.index'))
                ->where('noteStoreUrl', route('notes.store'))
            );
    }

    public function test_a_guest_never_receives_private_notes_in_the_reader(): void
    {
        $ebook = $this->ebookWithPages();
        Note::factory()->for($ebook, 'ebook')->create(['page' => 1]);

        $this->get(route('leitor.show', [$ebook, 1]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Reader/Show')
                ->has('notes', 0)
            );
    }
}
