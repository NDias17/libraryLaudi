<?php

namespace Tests\Feature\Jobs;

use App\Enums\EbookStatus;
use App\Jobs\ProcessEbookPdf;
use App\Models\Ebook;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class ProcessEbookPdfTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake(Ebook::CONTENT_DISK);
    }

    public function test_a_sample_pdf_is_split_into_pages(): void
    {
        $this->requireQpdf();

        $ebook = $this->ebookWithFixture('texto-simples.pdf');

        ProcessEbookPdf::dispatchSync($ebook);

        $ebook->refresh();

        $this->assertSame(EbookStatus::Rascunho, $ebook->status);
        $this->assertSame(2, $ebook->page_count);
        $this->assertNull($ebook->processing_error);
        $this->assertCount(2, $ebook->pages);

        foreach ($ebook->pages as $page) {
            $this->assertSame(595, $page->width);
            $this->assertSame(842, $page->height);
            $this->assertSame(0, $page->rotation);
            Storage::disk(Ebook::CONTENT_DISK)->assertExists($page->file_path);
        }
    }

    public function test_mixed_page_sizes_and_rotation_are_recorded(): void
    {
        $this->requireQpdf();

        $ebook = $this->ebookWithFixture('paginas-mistas.pdf');

        ProcessEbookPdf::dispatchSync($ebook);

        $ebook->refresh();
        $pages = $ebook->pages()->get();

        $this->assertSame(3, $ebook->page_count);
        $this->assertSame(595, $pages[0]->width);
        $this->assertSame(842, $pages[0]->height);
        $this->assertSame(0, $pages[0]->rotation);
        $this->assertSame(792, $pages[1]->width);
        $this->assertSame(612, $pages[1]->height);
        $this->assertSame(90, $pages[1]->rotation);
        $this->assertSame(400, $pages[2]->width);
        $this->assertSame(700, $pages[2]->height);
        $this->assertSame(0, $pages[2]->rotation);
    }

    public function test_the_text_layer_is_preserved(): void
    {
        $this->requireQpdf();
        $this->requirePdftotext();

        $ebook = $this->ebookWithFixture('texto-simples.pdf');

        ProcessEbookPdf::dispatchSync($ebook);

        $page = $ebook->pages()->firstOrFail();
        $path = Storage::disk(Ebook::CONTENT_DISK)->path($page->file_path);

        $process = new Process(['pdftotext', $path, '-']);
        $process->mustRun();

        $this->assertNotSame('', trim($process->getOutput()));
    }

    public function test_missing_original_marks_the_ebook_as_failed(): void
    {
        $this->requireQpdf();

        $ebook = Ebook::factory()->create([
            'original_path' => 'originals/missing.pdf',
        ]);

        ProcessEbookPdf::dispatchSync($ebook);

        $ebook->refresh();

        $this->assertSame(EbookStatus::Falhou, $ebook->status);
        $this->assertNotNull($ebook->processing_error);
        $this->assertDatabaseCount('ebook_pages', 0);
    }

    public function test_invalid_pdf_marks_the_ebook_as_failed(): void
    {
        $this->requireQpdf();

        Storage::disk(Ebook::CONTENT_DISK)->put('originals/invalid.pdf', 'not a pdf');

        $ebook = Ebook::factory()->create([
            'original_path' => 'originals/invalid.pdf',
        ]);

        ProcessEbookPdf::dispatchSync($ebook);

        $ebook->refresh();

        $this->assertSame(EbookStatus::Falhou, $ebook->status);
        $this->assertNotNull($ebook->processing_error);
        $this->assertDatabaseCount('ebook_pages', 0);
    }

    public function test_reprocessing_replaces_the_previous_pages(): void
    {
        $this->requireQpdf();

        $ebook = $this->ebookWithFixture('texto-simples.pdf');

        ProcessEbookPdf::dispatchSync($ebook);
        $firstIds = $ebook->pages()->pluck('id')->all();

        ProcessEbookPdf::dispatchSync($ebook);

        $ebook->refresh();

        $this->assertSame(2, $ebook->page_count);
        $this->assertCount(2, $ebook->pages);
        $this->assertSame(2, Ebook::query()->findOrFail($ebook->id)->pages()->count());
        $this->assertNotSame($firstIds, $ebook->pages()->pluck('id')->all());
    }

    private function ebookWithFixture(string $fixture): Ebook
    {
        Storage::disk(Ebook::CONTENT_DISK)->put(
            'originals/sample.pdf',
            file_get_contents(base_path('tests/Fixtures/pdf/'.$fixture)),
        );

        return Ebook::factory()->create([
            'original_path' => 'originals/sample.pdf',
            'page_count' => 0,
        ]);
    }

    private function requireQpdf(): void
    {
        $process = new Process([(string) config('ebooks.qpdf_binary'), '--version']);
        $process->run();

        if (! $process->isSuccessful()) {
            $this->markTestSkipped('qpdf não está instalado neste ambiente.');
        }
    }

    private function requirePdftotext(): void
    {
        $process = new Process(['pdftotext', '-v']);
        $process->run();

        if (! $process->isSuccessful()) {
            $this->markTestSkipped('pdftotext não está instalado neste ambiente.');
        }
    }
}
