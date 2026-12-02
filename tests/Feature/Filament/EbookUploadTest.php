<?php

namespace Tests\Feature\Filament;

use App\Filament\Resources\Ebooks\Pages\CreateEbook;
use App\Filament\Resources\Ebooks\Pages\EditEbook;
use App\Jobs\ProcessEbookPdf;
use App\Models\Ebook;
use App\Models\EbookPage;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class EbookUploadTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel(Filament::getPanel('admin'));
        Storage::fake(Ebook::COVER_DISK);
        Storage::fake(Ebook::CONTENT_DISK);
        Queue::fake();
    }

    public function test_an_admin_can_upload_a_cover_and_a_pdf(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $cover = UploadedFile::fake()->image('capa.jpg', 120, 180);
        $pdf = UploadedFile::fake()->create('livro.pdf', 32, 'application/pdf');

        Livewire::test(CreateEbook::class)
            ->fillForm([
                'title' => 'Livro com ficheiros',
                'slug' => 'livro-com-ficheiros',
                'price_kz' => 1500,
                'preview_pages' => 2,
                'cover_path' => $cover,
                'pdf_upload' => $pdf,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $ebook = Ebook::query()->firstOrFail();

        $this->assertNotNull($ebook->cover_path);
        $this->assertNotNull($ebook->original_path);
        $this->assertStringStartsWith('capas/', $ebook->cover_path);
        $this->assertStringStartsWith('originals/', $ebook->original_path);
        Storage::disk(Ebook::COVER_DISK)->assertExists($ebook->cover_path);
        Storage::disk(Ebook::CONTENT_DISK)->assertExists($ebook->original_path);
        Queue::assertPushed(ProcessEbookPdf::class, 1);
    }

    public function test_invalid_file_types_are_rejected_without_dispatching_the_job(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        Livewire::test(CreateEbook::class)
            ->fillForm([
                'title' => 'Livro inválido',
                'slug' => 'livro-invalido',
                'price_kz' => 1000,
                'preview_pages' => 1,
                'cover_path' => UploadedFile::fake()->create('capa.exe', 4, 'application/x-msdownload'),
                'pdf_upload' => UploadedFile::fake()->create('livro.exe', 4, 'application/x-msdownload'),
            ])
            ->call('create')
            ->assertHasFormErrors(['cover_path', 'pdf_upload']);

        $this->assertDatabaseCount('ebooks', 0);
        Queue::assertNothingPushed();
    }

    public function test_files_larger_than_the_configured_limit_are_rejected(): void
    {
        config()->set('ebooks.cover_max_kb', 1);
        config()->set('ebooks.pdf_max_kb', 1);

        $this->actingAs(User::factory()->admin()->create());

        Livewire::test(CreateEbook::class)
            ->fillForm([
                'title' => 'Livro grande',
                'slug' => 'livro-grande',
                'price_kz' => 1000,
                'preview_pages' => 1,
                'cover_path' => UploadedFile::fake()->image('capa.jpg', 120, 180),
                'pdf_upload' => UploadedFile::fake()->create('livro.pdf', 16, 'application/pdf'),
            ])
            ->call('create')
            ->assertHasFormErrors(['pdf_upload'])
            ->assertSee('O PDF não pode ter mais de 1 KB.');

        $this->assertDatabaseCount('ebooks', 0);
        Queue::assertNothingPushed();
    }

    public function test_reuploading_the_pdf_dispatches_the_job_and_keeps_the_old_pages(): void
    {
        $ebook = Ebook::factory()->create([
            'original_path' => 'originals/antigo.pdf',
            'page_count' => 2,
        ]);
        Storage::disk(Ebook::CONTENT_DISK)->put('originals/antigo.pdf', 'antigo');
        $pages = EbookPage::factory()->count(2)->for($ebook)
            ->sequence(fn ($sequence) => ['number' => $sequence->index + 1])
            ->create();

        $this->actingAs(User::factory()->admin()->create());

        Livewire::test(EditEbook::class, ['record' => $ebook->getRouteKey()])
            ->fillForm([
                'pdf_upload' => UploadedFile::fake()->create('novo.pdf', 32, 'application/pdf'),
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $ebook->refresh();

        $this->assertNotSame('originals/antigo.pdf', $ebook->original_path);
        Storage::disk(Ebook::CONTENT_DISK)->assertExists($ebook->original_path);
        Storage::disk(Ebook::CONTENT_DISK)->assertExists('originals/antigo.pdf');
        $this->assertSame(2, $ebook->pages()->count());

        foreach ($pages as $page) {
            $this->assertDatabaseHas('ebook_pages', ['id' => $page->id]);
        }

        Queue::assertPushed(ProcessEbookPdf::class, 1);
    }

    public function test_replacing_the_cover_deletes_the_old_file(): void
    {
        $ebook = Ebook::factory()->create(['cover_path' => 'capas/antiga.jpg']);
        Storage::disk(Ebook::COVER_DISK)->put('capas/antiga.jpg', 'antiga');

        $this->actingAs(User::factory()->admin()->create());

        Livewire::test(EditEbook::class, ['record' => $ebook->getRouteKey()])
            ->fillForm([
                'cover_path' => UploadedFile::fake()->image('nova.jpg', 120, 180),
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $ebook->refresh();

        $this->assertNotSame('capas/antiga.jpg', $ebook->cover_path);
        Storage::disk(Ebook::COVER_DISK)->assertExists($ebook->cover_path);
        Storage::disk(Ebook::COVER_DISK)->assertMissing('capas/antiga.jpg');
        Queue::assertNothingPushed();
    }

    public function test_private_paths_are_not_shown_in_the_panel(): void
    {
        $ebook = Ebook::factory()->create([
            'cover_path' => 'capas/publica.jpg',
            'original_path' => 'originals/segredo.pdf',
        ]);
        Storage::disk(Ebook::COVER_DISK)->put('capas/publica.jpg', 'capa');
        Storage::disk(Ebook::CONTENT_DISK)->put('originals/segredo.pdf', 'pdf');

        $this->actingAs(User::factory()->admin()->create());

        $this->get('/painel/ebooks')
            ->assertOk()
            ->assertDontSee('originals/segredo.pdf');

        Livewire::test(EditEbook::class, ['record' => $ebook->getRouteKey()])
            ->assertDontSee('originals/segredo.pdf')
            ->assertFormFieldDoesNotExist('original_path');
    }
}
