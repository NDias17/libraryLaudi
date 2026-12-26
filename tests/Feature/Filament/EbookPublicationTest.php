<?php

namespace Tests\Feature\Filament;

use App\Enums\EbookStatus;
use App\Enums\LegacyPublicationStatus;
use App\Filament\Resources\Ebooks\Pages\EditEbook;
use App\Filament\Resources\Ebooks\Pages\ListEbooks;
use App\Filament\Resources\Ebooks\Pages\ViewEbook;
use App\Jobs\IssueCouponsForEbook;
use App\Jobs\ProcessEbookPdf;
use App\Models\Ebook;
use App\Models\EbookPage;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class EbookPublicationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel(Filament::getPanel('admin'));
        Queue::fake();
    }

    public function test_publish_is_disabled_without_processed_pages(): void
    {
        $ebook = Ebook::factory()->create([
            'page_count' => 0,
            'preview_pages' => 0,
        ]);

        $this->actingAs($this->admin());

        Livewire::test(ListEbooks::class)
            ->assertTableActionVisible('publish', $ebook)
            ->assertTableActionDisabled('publish', $ebook);
    }

    public function test_publish_is_disabled_when_preview_exceeds_page_count(): void
    {
        $ebook = $this->ebookWithPages(pageCount: 1, previewPages: 2);

        $this->actingAs($this->admin());

        Livewire::test(ListEbooks::class)
            ->assertTableActionVisible('publish', $ebook)
            ->assertTableActionDisabled('publish', $ebook);
    }

    public function test_publication_blockers_are_explained_on_the_record_pages(): void
    {
        $ebook = $this->ebookWithPages(pageCount: 1, previewPages: 2);

        $this->actingAs($this->admin());

        Livewire::test(EditEbook::class, ['record' => $ebook->getRouteKey()])
            ->assertSee('A degustação tem 2 páginas, mas o Ebook tem 1; reduz a degustação.')
            ->assertActionVisible('publish')
            ->assertActionDisabled('publish');

        Livewire::test(ViewEbook::class, ['record' => $ebook->getRouteKey()])
            ->assertSee('A degustação tem 2 páginas, mas o Ebook tem 1; reduz a degustação.')
            ->assertActionVisible('publish')
            ->assertActionDisabled('publish');
    }

    public function test_published_ebooks_show_unpublish_as_the_next_step(): void
    {
        $ebook = $this->ebookWithPages(status: EbookStatus::Publicado, publishedAt: now());

        $this->actingAs($this->admin());

        Livewire::test(EditEbook::class, ['record' => $ebook->getRouteKey()])
            ->assertSee('Publicado. Próximo passo: usa «Despublicar» se precisares de o retirar do catálogo.')
            ->assertDontSee('Pronto para publicar.')
            ->assertActionHidden('publish')
            ->assertActionVisible('unpublish');

        Livewire::test(ViewEbook::class, ['record' => $ebook->getRouteKey()])
            ->assertSee('Publicado. Próximo passo: usa «Despublicar» se precisares de o retirar do catálogo.')
            ->assertDontSee('Pronto para publicar.')
            ->assertActionHidden('publish')
            ->assertActionVisible('unpublish');
    }

    public function test_failed_reprocessing_with_old_pages_is_not_presented_as_ready_to_publish(): void
    {
        $ebook = $this->ebookWithPages(status: EbookStatus::Falhou);
        $ebook->forceFill(['processing_error' => 'PDF corrompido.'])->save();

        $this->actingAs($this->admin());

        Livewire::test(EditEbook::class, ['record' => $ebook->getRouteKey()])
            ->assertSee('O último processamento falhou. As páginas anteriores continuam guardadas, mas este Ebook não pode ser publicado até o PDF ser reprocessado com sucesso.')
            ->assertDontSee('Pronto para publicar.')
            ->assertActionDisabled('publish')
            ->assertActionVisible('reprocess');

        Livewire::test(ViewEbook::class, ['record' => $ebook->getRouteKey()])
            ->assertSee('O último processamento falhou. As páginas anteriores continuam guardadas, mas este Ebook não pode ser publicado até o PDF ser reprocessado com sucesso.')
            ->assertDontSee('Pronto para publicar.')
            ->assertActionDisabled('publish')
            ->assertActionVisible('reprocess');
    }

    public function test_failed_reprocessing_of_a_published_ebook_keeps_its_previous_pages_and_allows_retry(): void
    {
        $ebook = $this->ebookWithPages(status: EbookStatus::Publicado, publishedAt: now());
        $ebook->forceFill(['processing_error' => 'PDF corrompido.'])->save();

        $this->actingAs($this->admin());

        Livewire::test(EditEbook::class, ['record' => $ebook->getRouteKey()])
            ->assertSee('Publicado. O último reprocessamento falhou; as páginas anteriores continuam disponíveis. Reprocessa o PDF para tentar novamente.')
            ->assertDontSee('Pronto para publicar.')
            ->assertActionVisible('unpublish')
            ->assertActionVisible('reprocess');

        Livewire::test(ViewEbook::class, ['record' => $ebook->getRouteKey()])
            ->assertSee('Publicado. O último reprocessamento falhou; as páginas anteriores continuam disponíveis. Reprocessa o PDF para tentar novamente.')
            ->assertDontSee('Pronto para publicar.')
            ->assertActionVisible('unpublish')
            ->assertActionVisible('reprocess');
    }

    public function test_publishing_from_the_edit_page_refreshes_the_status_message(): void
    {
        $ebook = $this->ebookWithPages();

        $this->actingAs($this->admin());

        Livewire::test(EditEbook::class, ['record' => $ebook->getRouteKey()])
            ->callAction('publish')
            ->assertHasNoActionErrors()
            ->assertSee('Publicado. Próximo passo: usa «Despublicar» se precisares de o retirar do catálogo.')
            ->assertActionHidden('publish')
            ->assertActionVisible('unpublish');

        $this->assertSame(EbookStatus::Publicado, $ebook->fresh()->status);
    }

    public function test_publishing_from_the_view_page_refreshes_the_status_message(): void
    {
        $ebook = $this->ebookWithPages();

        $this->actingAs($this->admin());

        Livewire::test(ViewEbook::class, ['record' => $ebook->getRouteKey()])
            ->callAction('publish')
            ->assertHasNoActionErrors()
            ->assertSee('Publicado. Próximo passo: usa «Despublicar» se precisares de o retirar do catálogo.')
            ->assertActionHidden('publish')
            ->assertActionVisible('unpublish');

        $this->assertSame(EbookStatus::Publicado, $ebook->fresh()->status);
    }

    public function test_editorial_actions_are_available_on_edit_and_view_pages(): void
    {
        $ebook = $this->ebookWithPages();
        $ebook->forceFill([
            'legacy_publication_status' => LegacyPublicationStatus::Unclassified,
        ])->save();

        $this->actingAs($this->admin());

        Livewire::test(EditEbook::class, ['record' => $ebook->getRouteKey()])
            ->assertActionVisible('publish')
            ->assertActionVisible('reprocess');

        Livewire::test(ViewEbook::class, ['record' => $ebook->getRouteKey()])
            ->assertActionVisible('publish')
            ->assertActionVisible('reprocess')
            ->assertActionVisible('classify_legacy');
    }

    public function test_preview_pages_cannot_be_saved_above_processed_page_count(): void
    {
        $ebook = $this->ebookWithPages(pageCount: 2, previewPages: 1);

        $this->actingAs($this->admin());

        Livewire::test(EditEbook::class, ['record' => $ebook->getRouteKey()])
            ->fillForm(['preview_pages' => 3])
            ->call('save')
            ->assertHasFormErrors(['preview_pages']);

        $this->assertSame(1, $ebook->fresh()->preview_pages);
    }

    public function test_slug_is_normalized_to_lowercase_hyphenated_preview(): void
    {
        $ebook = $this->ebookWithPages();

        $this->actingAs($this->admin());

        Livewire::test(EditEbook::class, ['record' => $ebook->getRouteKey()])
            ->fillForm(['slug' => 'Meu Ebook Novo'])
            ->assertFormSet(['slug' => 'meu-ebook-novo'])
            ->assertSee('Gerado a partir do título. Pode ser editado.');
    }

    public function test_publish_is_disabled_while_the_pdf_is_processing(): void
    {
        $ebook = $this->ebookWithPages(status: EbookStatus::AProcessar);

        $this->actingAs($this->admin());

        Livewire::test(EditEbook::class, ['record' => $ebook->getRouteKey()])
            ->assertActionDoesNotExist('publish')
            ->assertActionDoesNotExist('reprocess')
            ->assertSee('A processar o PDF.');

        Livewire::test(ListEbooks::class)
            ->assertTableActionHidden('publish', $ebook)
            ->assertTableActionVisible('view', $ebook);
    }

    public function test_admin_can_publish_an_ebook_with_pages(): void
    {
        $ebook = $this->ebookWithPages();

        $this->actingAs($this->admin());

        Livewire::test(ListEbooks::class)
            ->callTableAction('publish', $ebook)
            ->assertHasNoActionErrors();

        $ebook->refresh();

        $this->assertSame(EbookStatus::Publicado, $ebook->status);
        $this->assertNotNull($ebook->published_at);
    }

    public function test_publish_is_hidden_for_an_already_published_ebook(): void
    {
        $ebook = $this->ebookWithPages(status: EbookStatus::Publicado, publishedAt: now());

        $this->actingAs($this->admin());

        Livewire::test(ListEbooks::class)
            ->assertTableActionHidden('publish', $ebook)
            ->assertTableActionVisible('unpublish', $ebook);
    }

    public function test_admin_can_unpublish_an_ebook_and_keep_its_pages(): void
    {
        $ebook = $this->ebookWithPages(status: EbookStatus::Publicado, publishedAt: now());

        $this->actingAs($this->admin());

        Livewire::test(ListEbooks::class)
            ->callTableAction('unpublish', $ebook)
            ->assertHasNoActionErrors();

        $ebook->refresh();

        $this->assertSame(EbookStatus::Rascunho, $ebook->status);
        $this->assertNull($ebook->published_at);
        $this->assertSame(2, $ebook->pages()->count());
    }

    public function test_unpublish_is_hidden_for_a_draft(): void
    {
        $ebook = $this->ebookWithPages();

        $this->actingAs($this->admin());

        Livewire::test(ListEbooks::class)
            ->assertTableActionHidden('unpublish', $ebook);
    }

    public function test_reprocess_dispatches_the_job_for_a_failed_ebook(): void
    {
        $ebook = $this->ebookWithPages(status: EbookStatus::Falhou);

        $this->actingAs($this->admin());

        Livewire::test(ListEbooks::class)
            ->callTableAction('reprocess', $ebook)
            ->assertHasNoActionErrors();

        Queue::assertPushed(
            ProcessEbookPdf::class,
            fn (ProcessEbookPdf $job): bool => $job->ebook->is($ebook),
        );
    }

    public function test_reprocess_is_hidden_without_an_original_pdf(): void
    {
        $ebook = Ebook::factory()->create([
            'status' => EbookStatus::Falhou,
            'original_path' => null,
        ]);

        $this->actingAs($this->admin());

        Livewire::test(ListEbooks::class)
            ->assertTableActionHidden('reprocess', $ebook);
    }

    public function test_reprocess_is_hidden_while_processing(): void
    {
        $ebook = $this->ebookWithPages(status: EbookStatus::AProcessar);

        $this->actingAs($this->admin());

        Livewire::test(ListEbooks::class)
            ->assertTableActionHidden('reprocess', $ebook);
    }

    public function test_processing_error_is_visible_but_truncated_in_the_view(): void
    {
        $error = str_repeat('detalhe do processamento ', 60);

        $ebook = Ebook::factory()->create([
            'status' => EbookStatus::Falhou,
            'processing_error' => $error,
        ]);

        $this->actingAs($this->admin());

        Livewire::test(ViewEbook::class, ['record' => $ebook->getRouteKey()])
            ->assertSuccessful()
            ->assertSee(Str::limit($error, 500));
    }

    public function test_page_count_and_processing_error_are_read_only_in_the_form(): void
    {
        $ebook = Ebook::factory()->create([
            'page_count' => 2,
            'processing_error' => 'Falha de teste.',
        ]);

        $this->actingAs($this->admin());

        Livewire::test(EditEbook::class, ['record' => $ebook->getRouteKey()])
            ->assertFormFieldExists('page_count', fn ($field): bool => $field->isDisabled())
            ->assertFormFieldExists('processing_error', fn ($field): bool => $field->isDisabled());
    }

    public function test_a_reader_cannot_access_the_publication_panel(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/painel/ebooks')
            ->assertForbidden();
    }

    public function test_a_legacy_unclassified_draft_is_blocked_until_classified(): void
    {
        $ebook = $this->ebookWithPages();
        $ebook->forceFill([
            'legacy_publication_status' => LegacyPublicationStatus::Unclassified,
        ])->save();

        $this->actingAs($this->admin());

        Livewire::test(ListEbooks::class)
            ->assertTableActionVisible('classify_legacy', $ebook)
            ->assertTableActionDisabled('publish', $ebook)
            ->callTableAction('classify_legacy', $ebook, [
                'legacy_publication_status' => LegacyPublicationStatus::NeverPublished->value,
            ])
            ->assertHasNoActionErrors();

        $ebook->refresh();

        $this->assertSame(
            LegacyPublicationStatus::NeverPublished,
            $ebook->legacy_publication_status,
        );
        $this->assertNull($ebook->coupons_issued_at);

        Livewire::test(ListEbooks::class)
            ->callTableAction('publish', $ebook)
            ->assertHasNoActionErrors();

        $this->assertSame(EbookStatus::Publicado, $ebook->fresh()->status);
        Queue::assertPushed(IssueCouponsForEbook::class);
    }

    public function test_a_legacy_previously_published_ebook_does_not_issue_coupons(): void
    {
        $ebook = $this->ebookWithPages();
        $ebook->forceFill([
            'legacy_publication_status' => LegacyPublicationStatus::Unclassified,
        ])->save();

        $this->actingAs($this->admin());

        Livewire::test(ListEbooks::class)
            ->callTableAction('classify_legacy', $ebook, [
                'legacy_publication_status' => LegacyPublicationStatus::PreviouslyPublished->value,
            ])
            ->assertHasNoActionErrors();

        $ebook->refresh();

        $this->assertSame(
            LegacyPublicationStatus::PreviouslyPublished,
            $ebook->legacy_publication_status,
        );
        $this->assertNotNull($ebook->coupons_issued_at);

        Livewire::test(ListEbooks::class)
            ->callTableAction('publish', $ebook)
            ->assertHasNoActionErrors();

        $this->assertSame(EbookStatus::Publicado, $ebook->fresh()->status);
        $this->assertNull($ebook->fresh()->first_published_at);
        Queue::assertNotPushed(IssueCouponsForEbook::class);
    }

    public function test_classify_legacy_is_hidden_after_classification(): void
    {
        $ebook = $this->ebookWithPages();
        $ebook->forceFill([
            'legacy_publication_status' => LegacyPublicationStatus::NeverPublished,
        ])->save();

        $this->actingAs($this->admin());

        Livewire::test(ListEbooks::class)
            ->assertTableActionHidden('classify_legacy', $ebook);
    }

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }

    private function ebookWithPages(
        int $pageCount = 2,
        int $previewPages = 1,
        EbookStatus $status = EbookStatus::Rascunho,
        mixed $publishedAt = null,
    ): Ebook {
        $ebook = Ebook::factory()->create([
            'page_count' => $pageCount,
            'preview_pages' => $previewPages,
            'status' => $status,
            'published_at' => $publishedAt,
            'original_path' => 'originals/livro.pdf',
        ]);

        for ($number = 1; $number <= $pageCount; $number++) {
            EbookPage::factory()->for($ebook)->create(['number' => $number]);
        }

        return $ebook;
    }
}
