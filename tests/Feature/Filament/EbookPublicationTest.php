<?php

namespace Tests\Feature\Filament;

use App\Enums\EbookStatus;
use App\Filament\Resources\Ebooks\Pages\EditEbook;
use App\Filament\Resources\Ebooks\Pages\ListEbooks;
use App\Filament\Resources\Ebooks\Pages\ViewEbook;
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

    public function test_publish_is_disabled_while_the_pdf_is_processing(): void
    {
        $ebook = $this->ebookWithPages(status: EbookStatus::AProcessar);

        $this->actingAs($this->admin());

        Livewire::test(ListEbooks::class)
            ->assertTableActionVisible('publish', $ebook)
            ->assertTableActionDisabled('publish', $ebook);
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
