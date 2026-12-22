<?php

namespace Tests\Feature\Jobs;

use App\Enums\EbookStatus;
use App\Jobs\ProcessEbookPdf;
use App\Models\Ebook;
use App\Models\EbookPage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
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

    public function test_a_failed_reprocessing_keeps_the_previous_page_count(): void
    {
        $this->requireQpdf();

        $ebook = Ebook::factory()->create(['original_path' => 'originals/missing.pdf']);
        $this->seedExistingPages($ebook, 2);

        ProcessEbookPdf::dispatchSync($ebook);

        $ebook->refresh();

        $this->assertSame(EbookStatus::Falhou, $ebook->status);
        $this->assertSame(2, $ebook->page_count);
        $this->assertCount(2, $ebook->pages);
    }

    public function test_the_previous_original_is_deleted_after_a_successful_processing(): void
    {
        $this->requireQpdf();

        Storage::disk(Ebook::CONTENT_DISK)->put('originals/antigo.pdf', 'antigo');
        $ebook = $this->ebookWithFixture('texto-simples.pdf');

        ProcessEbookPdf::dispatchSync($ebook, 'originals/antigo.pdf');

        Storage::disk(Ebook::CONTENT_DISK)->assertMissing('originals/antigo.pdf');
        Storage::disk(Ebook::CONTENT_DISK)->assertExists($ebook->original_path);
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
        $this->assertSame('O PDF não pôde ser lido. Verifica se está danificado ou protegido e volta a carregá-lo.', $ebook->processing_error);
        $this->assertDatabaseCount('ebook_pages', 0);
    }

    public function test_reprocessing_replaces_the_previous_pages(): void
    {
        $this->requireQpdf();

        $ebook = $this->ebookWithFixture('texto-simples.pdf');

        ProcessEbookPdf::dispatchSync($ebook);

        $firstIds = $ebook->pages()->pluck('id')->all();
        $firstPaths = $ebook->pages()->pluck('file_path')->all();
        $firstDirectory = dirname($firstPaths[0]);

        ProcessEbookPdf::dispatchSync($ebook);

        $ebook->refresh();
        $newPaths = $ebook->pages()->pluck('file_path')->all();

        $this->assertSame(2, $ebook->page_count);
        $this->assertCount(2, $ebook->pages);
        $this->assertNotSame($firstIds, $ebook->pages()->pluck('id')->all());
        $this->assertNotSame($firstPaths, $newPaths);
        $this->assertNotSame($firstDirectory, dirname($newPaths[0]));

        foreach ($firstPaths as $path) {
            Storage::disk(Ebook::CONTENT_DISK)->assertMissing($path);
        }

        foreach ($newPaths as $path) {
            Storage::disk(Ebook::CONTENT_DISK)->assertExists($path);
        }

        $this->assertSame(
            $this->sorted($newPaths),
            $this->sorted(Storage::disk(Ebook::CONTENT_DISK)->allFiles('pages/'.$ebook->id)),
            'A reprocessagem bem-sucedida não deve deixar ficheiros do conjunto anterior.',
        );
    }

    public function test_reprocessing_a_published_ebook_keeps_it_published(): void
    {
        $this->requireQpdf();

        $ebook = $this->ebookWithFixture('texto-simples.pdf');
        $ebook->forceFill(['status' => EbookStatus::Publicado, 'published_at' => now()])->save();

        $oldPaths = $this->seedExistingPages($ebook);

        ProcessEbookPdf::dispatchSync($ebook);

        $ebook->refresh();
        $newPaths = $ebook->pages()->pluck('file_path')->all();

        $this->assertSame(EbookStatus::Publicado, $ebook->status);
        $this->assertNotNull($ebook->published_at);
        $this->assertSame(2, $ebook->page_count);
        $this->assertNull($ebook->processing_error);

        foreach ($oldPaths as $path) {
            Storage::disk(Ebook::CONTENT_DISK)->assertMissing($path);
        }

        foreach ($newPaths as $path) {
            Storage::disk(Ebook::CONTENT_DISK)->assertExists($path);
        }
    }

    public function test_failed_reprocessing_of_a_published_ebook_keeps_it_published_and_intact(): void
    {
        $this->requireQpdf();

        $ebook = $this->ebookWithFixture('texto-simples.pdf');
        $ebook->forceFill(['status' => EbookStatus::Publicado, 'published_at' => now()])->save();

        $oldPaths = $this->seedExistingPages($ebook);
        $oldIds = $ebook->pages()->pluck('id')->all();

        Storage::disk(Ebook::CONTENT_DISK)->put('originals/sample.pdf', 'not a pdf');

        ProcessEbookPdf::dispatchSync($ebook);

        $ebook->refresh();

        $this->assertSame(EbookStatus::Publicado, $ebook->status);
        $this->assertNotNull($ebook->published_at);
        $this->assertNotNull($ebook->processing_error);
        $this->assertSame($oldIds, $ebook->pages()->pluck('id')->all());

        foreach ($oldPaths as $path) {
            Storage::disk(Ebook::CONTENT_DISK)->assertExists($path);
        }
    }

    public function test_reprocessing_failure_keeps_the_previous_pages_intact(): void
    {
        $this->requireQpdf();

        $ebook = $this->ebookWithFixture('texto-simples.pdf');
        $oldPaths = $this->seedExistingPages($ebook);
        $oldIds = $ebook->pages()->pluck('id')->all();

        Storage::disk(Ebook::CONTENT_DISK)->put('originals/sample.pdf', 'not a pdf');

        ProcessEbookPdf::dispatchSync($ebook);

        $ebook->refresh();

        $this->assertSame(EbookStatus::Falhou, $ebook->status);
        $this->assertSame($oldIds, $ebook->pages()->pluck('id')->all());

        foreach ($oldPaths as $path) {
            Storage::disk(Ebook::CONTENT_DISK)->assertExists($path);
        }

        $this->assertSame(
            $this->sorted($oldPaths),
            $this->sorted(Storage::disk(Ebook::CONTENT_DISK)->allFiles('pages/'.$ebook->id)),
        );
    }

    public function test_failure_during_the_swap_rolls_back_and_keeps_the_previous_pages(): void
    {
        $this->requireQpdf();

        $ebook = $this->ebookWithFixture('texto-simples.pdf');
        $oldPaths = $this->seedExistingPages($ebook);
        $oldIds = $ebook->pages()->pluck('id')->all();

        $created = 0;

        EbookPage::creating(function () use (&$created): void {
            if (++$created === 2) {
                throw new RuntimeException('Falha simulada durante a troca de páginas.');
            }
        });

        try {
            ProcessEbookPdf::dispatchSync($ebook);
        } finally {
            EbookPage::flushEventListeners();
        }

        $ebook->refresh();

        $this->assertSame(EbookStatus::Falhou, $ebook->status);
        $this->assertSame($oldIds, $ebook->pages()->pluck('id')->all());

        foreach ($oldPaths as $path) {
            Storage::disk(Ebook::CONTENT_DISK)->assertExists($path);
        }

        $this->assertSame(
            $this->sorted($oldPaths),
            $this->sorted(Storage::disk(Ebook::CONTENT_DISK)->allFiles('pages/'.$ebook->id)),
            'Um rollback não pode deixar ficheiros do conjunto novo.',
        );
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

    /**
     * Cria páginas já publicadas, com o formato anterior à pasta versionada.
     *
     * @return array<int, string>
     */
    private function seedExistingPages(Ebook $ebook, int $count = 2): array
    {
        $paths = [];

        for ($number = 1; $number <= $count; $number++) {
            $path = 'pages/'.$ebook->id.'/'.$number.'.pdf';

            Storage::disk(Ebook::CONTENT_DISK)->put($path, 'página antiga '.$number);

            EbookPage::create([
                'ebook_id' => $ebook->id,
                'number' => $number,
                'width' => 595,
                'height' => 842,
                'rotation' => 0,
                'file_path' => $path,
            ]);

            $paths[] = $path;
        }

        $ebook->forceFill(['page_count' => $count])->save();

        return $paths;
    }

    /**
     * @param  array<int, string>  $paths
     * @return array<int, string>
     */
    private function sorted(array $paths): array
    {
        sort($paths);

        return array_values($paths);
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
