<?php

namespace App\Jobs;

use App\Enums\EbookStatus;
use App\Models\Ebook;
use App\Models\EbookPage;
use App\Services\PdfProcessor;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

/**
 * Não é ShouldBeUnique: um re-upload enquanto um job está na fila tem de
 * gerar um novo job, senão o `original_path` novo ficaria sem processamento.
 * Cada execução trabalha num directório próprio e a troca é transaccional.
 */
final class ProcessEbookPdf implements ShouldQueue, ShouldQueueAfterCommit
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 600;

    public function __construct(
        public Ebook $ebook,
        public ?string $previousOriginalPath = null,
    ) {}

    public function handle(PdfProcessor $processor): void
    {
        $ebook = $this->ebook->fresh();

        if (! $ebook instanceof Ebook) {
            return;
        }

        $disk = Storage::disk(Ebook::CONTENT_DISK);
        $tempDirectory = sys_get_temp_dir().'/laudi-ebook-'.$ebook->id.'-'.Str::uuid();

        // Cada execução escreve numa pasta própria. As páginas antigas só são
        // removidas depois de o novo conjunto estar gravado e a transacção
        // confirmada, para que uma falha nunca deixe registos sem ficheiros.
        $newDirectory = 'pages/'.$ebook->id.'/'.Str::uuid();

        $previousStatus = $ebook->status;
        $hadPages = $ebook->pages()->exists();

        // Um Ebook publicado com páginas válidas continua visível durante a
        // reprocessagem; só perde esse estado se não houver nada para servir.
        $keepPublished = $previousStatus === EbookStatus::Publicado && $hadPages;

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

            if (! $keepPublished) {
                $ebook->markAsProcessing();
            }

            $pages = $processor->process($localOriginal, $tempDirectory.'/pages');

            $this->storePages($disk, $newDirectory, $pages);

            $oldPaths = $ebook->pages()->pluck('file_path')->all();

            DB::transaction(function () use ($ebook, $newDirectory, $pages, $keepPublished): void {
                $ebook->pages()->delete();

                foreach ($pages as $page) {
                    EbookPage::create([
                        'ebook_id' => $ebook->id,
                        'number' => $page['number'],
                        'width' => $page['width'],
                        'height' => $page['height'],
                        'rotation' => $page['rotation'],
                        'file_path' => $this->pagePath($newDirectory, $page['number']),
                    ]);
                }

                $ebook->markAsReady(count($pages), $keepPublished);
            });
        } catch (Throwable $exception) {
            // A transacção reverteu: os registos antigos continuam válidos e só
            // o conjunto novo (ainda não referenciado) pode ser apagado.
            $disk->deleteDirectory($newDirectory);
            $ebook->markAsFailed(
                $exception->getMessage(),
                $keepPublished ? EbookStatus::Publicado : null,
            );
            report($exception);

            return;
        } finally {
            File::deleteDirectory($tempDirectory);
        }

        // A partir daqui o novo conjunto já é o oficial. Uma falha na limpeza
        // só pode deixar ficheiros órfãos; nunca pode apagar as páginas novas
        // nem marcar o Ebook como falhado.
        try {
            $this->deleteOldPages($disk, $ebook, $oldPaths, $newDirectory);
        } catch (Throwable $exception) {
            report($exception);
        }

        // O original anterior só é removido depois de o novo conjunto estar
        // confirmado; uma falha de limpeza nunca invalida o processamento.
        if ($this->previousOriginalPath !== null && $this->previousOriginalPath !== $ebook->original_path) {
            try {
                if ($disk->exists($this->previousOriginalPath)) {
                    $disk->delete($this->previousOriginalPath);
                }
            } catch (Throwable $exception) {
                report($exception);
            }
        }
    }

    /**
     * @param  array<int, array{number: int, source: string, width: int, height: int, rotation: int}>  $pages
     */
    private function storePages(Filesystem $disk, string $directory, array $pages): void
    {
        foreach ($pages as $page) {
            $source = fopen($page['source'], 'rb');

            if ($source === false) {
                throw new RuntimeException('Não foi possível ler a página processada.');
            }

            try {
                if (! $disk->put($this->pagePath($directory, $page['number']), $source)) {
                    throw new RuntimeException('Não foi possível gravar a página processada.');
                }
            } finally {
                fclose($source);
            }
        }
    }

    private function pagePath(string $directory, int $number): string
    {
        return $directory.'/'.$number.'.pdf';
    }

    /**
     * Remove os ficheiros do conjunto anterior apenas depois do commit.
     *
     * Pastas de versões antigas são apagadas por inteiro. A pasta base
     * `pages/{ebook_id}` pode conter o novo conjunto (ou páginas de um
     * formato anterior), por isso nunca é removida.
     *
     * @param  array<int, string>  $oldPaths
     */
    private function deleteOldPages(Filesystem $disk, Ebook $ebook, array $oldPaths, string $newDirectory): void
    {
        $baseDirectory = 'pages/'.$ebook->id;
        $oldDirectories = [];

        foreach ($oldPaths as $path) {
            if ($disk->exists($path)) {
                $disk->delete($path);
            }

            $directory = dirname($path);

            if ($directory !== $baseDirectory && str_starts_with($directory, $baseDirectory.'/')) {
                $oldDirectories[$directory] = true;
            }
        }

        foreach (array_keys($oldDirectories) as $directory) {
            if ($directory !== $newDirectory) {
                $disk->deleteDirectory($directory);
            }
        }
    }
}
