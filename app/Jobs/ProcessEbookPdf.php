<?php

namespace App\Jobs;

use App\Models\Ebook;
use App\Models\EbookPage;
use App\Services\PdfProcessor;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

final class ProcessEbookPdf implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 600;

    public function __construct(public Ebook $ebook) {}

    public function handle(PdfProcessor $processor): void
    {
        $ebook = $this->ebook->fresh();

        if (! $ebook instanceof Ebook) {
            return;
        }

        $disk = Storage::disk(Ebook::CONTENT_DISK);
        $tempDirectory = sys_get_temp_dir().'/laudi-ebook-'.$ebook->id.'-'.Str::uuid();

        try {
            if (blank($ebook->original_path) || ! $disk->exists($ebook->original_path)) {
                throw new RuntimeException('O PDF original não foi encontrado no armazenamento privado.');
            }

            File::ensureDirectoryExists($tempDirectory.'/pages');

            $localOriginal = $tempDirectory.'/original.pdf';
            $stream = $disk->readStream($ebook->original_path);

            if (! is_resource($stream)) {
                throw new RuntimeException('Não foi possível ler o PDF original.');
            }

            $target = fopen($localOriginal, 'wb');

            if ($target === false) {
                fclose($stream);

                throw new RuntimeException('Não foi possível criar o ficheiro temporário do PDF.');
            }

            stream_copy_to_stream($stream, $target);
            fclose($stream);
            fclose($target);

            $ebook->markAsProcessing();

            $pages = $processor->process($localOriginal, $tempDirectory.'/pages');

            DB::transaction(function () use ($disk, $ebook, $pages): void {
                $ebook->pages()->delete();
                $disk->deleteDirectory('pages/'.$ebook->id);

                foreach ($pages as $page) {
                    $path = 'pages/'.$ebook->id.'/'.$page['number'].'.pdf';
                    $source = fopen($page['source'], 'rb');

                    if ($source === false) {
                        throw new RuntimeException('Não foi possível ler a página processada.');
                    }

                    $disk->put($path, $source);
                    fclose($source);

                    EbookPage::create([
                        'ebook_id' => $ebook->id,
                        'number' => $page['number'],
                        'width' => $page['width'],
                        'height' => $page['height'],
                        'rotation' => $page['rotation'],
                        'file_path' => $path,
                    ]);
                }

                $ebook->markAsReady(count($pages));
            });
        } catch (Throwable $exception) {
            $disk->deleteDirectory('pages/'.$ebook->id);
            $ebook->markAsFailed($exception->getMessage());
            report($exception);
        } finally {
            File::deleteDirectory($tempDirectory);
        }
    }
}
