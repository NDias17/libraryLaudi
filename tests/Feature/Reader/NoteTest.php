<?php

namespace Tests\Feature\Reader;

use App\Models\Ebook;
use App\Models\EbookPage;
use App\Models\Note;
use App\Models\Purchase;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class NoteTest extends TestCase
{
    use RefreshDatabase;

    private function ebookWithPages(int $pageCount = 3, int $previewPages = 1): Ebook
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

    /**
     * @return array<string, mixed>
     */
    private function payload(int $page = 1): array
    {
        return [
            'page' => $page,
            'color' => 'sand',
            'selected_text' => 'à pausa silenciosa que oferecemos ao espírito',
            'position' => [
                [
                    'x' => 0.12,
                    'y' => 0.24,
                    'width' => 0.46,
                    'height' => 0.05,
                ],
                [
                    'x' => 0.12,
                    'y' => 0.30,
                    'width' => 0.20,
                    'height' => 0.05,
                ],
            ],
            'body' => 'Guardar este ritual para reler devagar.',
        ];
    }

    public function test_guest_cannot_create_a_note(): void
    {
        $ebook = $this->ebookWithPages();

        $this->postJson(route('leitor.notas.store', $ebook), $this->payload())
            ->assertUnauthorized();
    }

    public function test_reader_can_create_a_note_on_a_preview_page(): void
    {
        $ebook = $this->ebookWithPages();
        $reader = User::factory()->create();

        $response = $this->actingAs($reader)
            ->postJson(route('leitor.notas.store', $ebook), $this->payload())
            ->assertCreated()
            ->assertJsonPath('note.page', 1)
            ->assertJsonPath('note.color', 'sand')
            ->assertJsonPath(
                'note.selected_text',
                'à pausa silenciosa que oferecemos ao espírito',
            );

        $noteId = $response->json('note.id');

        $this->assertDatabaseHas('notes', [
            'id' => $noteId,
            'user_id' => $reader->id,
            'ebook_id' => $ebook->id,
            'page' => 1,
            'color' => 'sand',
            'body' => 'Guardar este ritual para reler devagar.',
        ]);
    }

    public function test_note_can_be_a_marker_without_body(): void
    {
        $ebook = $this->ebookWithPages();
        $reader = User::factory()->create();
        $payload = $this->payload();
        $payload['body'] = null;

        $this->actingAs($reader)
            ->postJson(route('leitor.notas.store', $ebook), $payload)
            ->assertCreated()
            ->assertJsonPath('note.body', null);
    }

    public function test_only_the_four_ui_colours_are_accepted(): void
    {
        $ebook = $this->ebookWithPages();
        $reader = User::factory()->create();
        $payload = $this->payload();
        $payload['color'] = 'clay';

        $this->actingAs($reader)
            ->postJson(route('leitor.notas.store', $ebook), $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('color');
    }

    public function test_position_must_be_normalised_to_the_page(): void
    {
        $ebook = $this->ebookWithPages();
        $reader = User::factory()->create();
        $payload = $this->payload();
        $payload['position'][0]['x'] = 1.2;

        $this->actingAs($reader)
            ->postJson(route('leitor.notas.store', $ebook), $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('position.0.x');
    }

    public function test_position_rectangle_must_fit_inside_the_page(): void
    {
        $ebook = $this->ebookWithPages();
        $reader = User::factory()->create();

        $horizontalOverflow = $this->payload();
        $horizontalOverflow['position'][0]['x'] = 0.8;
        $horizontalOverflow['position'][0]['width'] = 0.4;

        $this->actingAs($reader)
            ->postJson(route('leitor.notas.store', $ebook), $horizontalOverflow)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('position');

        $verticalOverflow = $this->payload();
        $verticalOverflow['position'][0]['y'] = 0.8;
        $verticalOverflow['position'][0]['height'] = 0.4;

        $this->actingAs($reader)
            ->postJson(route('leitor.notas.store', $ebook), $verticalOverflow)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('position');

        $this->assertDatabaseCount('notes', 0);
    }

    public function test_selected_text_and_position_are_required(): void
    {
        $ebook = $this->ebookWithPages();
        $reader = User::factory()->create();
        $payload = $this->payload();
        unset($payload['selected_text'], $payload['position']);

        $this->actingAs($reader)
            ->postJson(route('leitor.notas.store', $ebook), $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['selected_text', 'position']);
    }

    public function test_page_must_exist_in_the_ebook(): void
    {
        $ebook = $this->ebookWithPages();
        $reader = User::factory()->create();

        $this->actingAs($reader)
            ->postJson(route('leitor.notas.store', $ebook), $this->payload(99))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('page');
    }

    public function test_reader_cannot_note_a_paid_page_without_a_purchase(): void
    {
        $ebook = $this->ebookWithPages(pageCount: 3, previewPages: 1);
        $reader = User::factory()->create();

        $this->actingAs($reader)
            ->postJson(route('leitor.notas.store', $ebook), $this->payload(2))
            ->assertForbidden();
    }

    public function test_reader_with_an_approved_purchase_can_note_a_paid_page(): void
    {
        $ebook = $this->ebookWithPages(pageCount: 3, previewPages: 1);
        $reader = User::factory()->create();

        Purchase::factory()
            ->for($reader, 'user')
            ->for($ebook)
            ->approved()
            ->create();

        $this->actingAs($reader)
            ->postJson(route('leitor.notas.store', $ebook), $this->payload(2))
            ->assertCreated();
    }

    public function test_another_reader_cannot_update_or_delete_a_note(): void
    {
        $ebook = $this->ebookWithPages();
        $reader = User::factory()->create();
        $note = Note::factory()
            ->for($reader, 'user')
            ->for($ebook, 'ebook')
            ->create(['color' => 'sand', 'body' => 'Original']);

        $this->actingAs(User::factory()->create())
            ->patchJson(
                route('leitor.notas.update', [$ebook, $note]),
                ['color' => 'cocoa', 'body' => 'Alterada'],
            )
            ->assertForbidden();

        $this->actingAs(User::factory()->create())
            ->deleteJson(route('leitor.notas.destroy', [$ebook, $note]))
            ->assertForbidden();

        $this->assertDatabaseHas('notes', [
            'id' => $note->id,
            'color' => 'sand',
            'body' => 'Original',
        ]);
    }

    public function test_staff_cannot_create_update_or_delete_a_note(): void
    {
        $ebook = $this->ebookWithPages();
        $reader = User::factory()->create();
        $note = Note::factory()
            ->for($reader, 'user')
            ->for($ebook, 'ebook')
            ->create();

        foreach ([User::factory()->admin()->create(), User::factory()->developer()->create()] as $staff) {
            $this->actingAs($staff)
                ->postJson(route('leitor.notas.store', $ebook), $this->payload())
                ->assertForbidden();

            $this->actingAs($staff)
                ->patchJson(
                    route('leitor.notas.update', [$ebook, $note]),
                    ['body' => 'Alterada'],
                )
                ->assertForbidden();

            $this->actingAs($staff)
                ->deleteJson(route('leitor.notas.destroy', [$ebook, $note]))
                ->assertForbidden();
        }
    }

    public function test_owner_can_update_colour_and_body(): void
    {
        $ebook = $this->ebookWithPages();
        $reader = User::factory()->create();
        $note = Note::factory()
            ->for($reader, 'user')
            ->for($ebook, 'ebook')
            ->create(['color' => 'sand', 'body' => 'Original']);

        $this->actingAs($reader)
            ->patchJson(
                route('leitor.notas.update', [$ebook, $note]),
                ['color' => 'cocoa', 'body' => 'Actualizada'],
            )
            ->assertOk()
            ->assertJsonPath('note.color', 'cocoa')
            ->assertJsonPath('note.body', 'Actualizada');

        $this->assertDatabaseHas('notes', [
            'id' => $note->id,
            'color' => 'cocoa',
            'body' => 'Actualizada',
        ]);
    }

    public function test_owner_can_delete_a_note(): void
    {
        $ebook = $this->ebookWithPages();
        $reader = User::factory()->create();
        $note = Note::factory()
            ->for($reader, 'user')
            ->for($ebook, 'ebook')
            ->create();

        $this->actingAs($reader)
            ->deleteJson(route('leitor.notas.destroy', [$ebook, $note]))
            ->assertNoContent();

        $this->assertDatabaseMissing('notes', ['id' => $note->id]);
    }

    public function test_a_note_from_another_ebook_is_not_found(): void
    {
        $ebook = $this->ebookWithPages();
        $otherEbook = $this->ebookWithPages();
        $reader = User::factory()->create();
        $note = Note::factory()
            ->for($reader, 'user')
            ->for($otherEbook, 'ebook')
            ->create();

        $this->actingAs($reader)
            ->patchJson(
                route('leitor.notas.update', [$ebook, $note]),
                ['body' => 'Alterada'],
            )
            ->assertNotFound();
    }

    public function test_reader_receives_only_their_accessible_notes(): void
    {
        $ebook = $this->ebookWithPages(pageCount: 3, previewPages: 1);
        $reader = User::factory()->create();
        $otherReader = User::factory()->create();

        $ownNote = Note::factory()
            ->for($reader, 'user')
            ->for($ebook, 'ebook')
            ->selection()
            ->create([
                'page' => 1,
                'color' => 'sand',
                'selected_text' => 'trecho privado',
            ]);
        Note::factory()
            ->for($reader, 'user')
            ->for($ebook, 'ebook')
            ->create(['page' => 2]);
        Note::factory()
            ->for($otherReader, 'user')
            ->for($ebook, 'ebook')
            ->create(['page' => 1]);

        $this->actingAs($reader)
            ->get(route('leitor.show', [$ebook, 1]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Reader/Show')
                ->has('notes', 1)
                ->where('notes.0.id', $ownNote->id)
                ->where('notes.0.page', 1)
                ->where('notes.0.color', 'sand')
                ->where('notes.0.selected_text', 'trecho privado')
                ->has('notes.0.position', 1)
            );
    }

    public function test_legacy_clay_is_presented_as_sand_in_the_reader(): void
    {
        $ebook = $this->ebookWithPages();
        $reader = User::factory()->create();

        Note::factory()
            ->for($reader, 'user')
            ->for($ebook, 'ebook')
            ->create(['page' => 1, 'color' => 'clay']);

        $this->actingAs($reader)
            ->get(route('leitor.show', [$ebook, 1]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Reader/Show')
                ->where('notes.0.color', 'sand')
            );
    }

    public function test_guest_receives_no_notes(): void
    {
        $ebook = $this->ebookWithPages();

        $this->get(route('leitor.show', [$ebook, 1]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Reader/Show')
                ->has('notes', 0)
            );
    }

    public function test_note_policy_still_allows_only_the_owner(): void
    {
        $reader = User::factory()->create();
        $note = Note::factory()->for($reader, 'user')->create();

        $this->assertTrue(Gate::forUser($reader)->allows('update', $note));
        $this->assertFalse(
            Gate::forUser(User::factory()->create())->allows('update', $note),
        );
    }
}
