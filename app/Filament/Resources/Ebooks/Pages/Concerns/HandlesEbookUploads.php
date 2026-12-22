<?php

namespace App\Filament\Resources\Ebooks\Pages\Concerns;

use App\Jobs\ProcessEbookPdf;
use App\Models\Ebook;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Liga os uploads do formulário ao armazenamento e ao pipeline de PDF.
 *
 * O PDF é guardado pelo FileUpload no disco privado antes de o Ebook ser
 * gravado; o caminho fica apenas no estado do formulário. O job só é
 * despachado depois de o Ebook existir e o caminho estar guardado na base
 * de dados.
 */
trait HandlesEbookUploads
{
    private ?string $uploadedPdfPath = null;

    private ?string $previousCoverPath = null;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        // A capa é sincronizada depois de gravar, quando o FileUpload já
        // substituiu o estado temporário pelo caminho definitivo no disco.
        Arr::forget($data, 'cover_path');
        $this->uploadedPdfPath = $this->normalizePath(Arr::pull($data, 'pdf_upload'));

        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        $ebook = $this->ebook();
        $this->previousCoverPath = $ebook?->cover_path;

        Arr::forget($data, 'cover_path');
        $this->uploadedPdfPath = $this->normalizePath(Arr::pull($data, 'pdf_upload'));

        return $data;
    }

    protected function afterCreate(): void
    {
        DB::afterCommit(function (): void {
            $this->syncCover();
            $this->dispatchPdfProcessing();
        });
    }

    protected function afterSave(): void
    {
        DB::afterCommit(function (): void {
            $this->syncCover();
            $this->dispatchPdfProcessing();
            $this->deletePreviousCover();
        });
    }

    private function ebook(): ?Ebook
    {
        $record = $this->record;

        return $record instanceof Ebook ? $record : null;
    }

    private function syncCover(): void
    {
        $ebook = $this->ebook();

        if (! $ebook instanceof Ebook) {
            return;
        }

        // O estado raw conserva o mapa de ficheiros quando um campo com ficheiro
        // existente recebe um novo upload; o último valor é o novo ficheiro.
        $path = $this->normalizePath(Arr::get($this->form->getRawState(), 'cover_path'));

        if ($path === null || ! str_starts_with($path, 'capas/') || $path === $ebook->cover_path) {
            return;
        }

        $ebook->forceFill(['cover_path' => $path])->save();
    }

    private function dispatchPdfProcessing(): void
    {
        $ebook = $this->ebook();

        if (! $ebook instanceof Ebook) {
            return;
        }

        $path = $this->uploadedPdfPath;

        if ($path === null) {
            $state = Arr::get($this->form->getRawState(), 'pdf_upload');

            if ($state instanceof UploadedFile) {
                $path = $state->store('originals', Ebook::CONTENT_DISK);
            } else {
                $path = $this->normalizePath($state);
            }
        }

        if ($path === null || ! str_starts_with($path, 'originals/') || $path === $ebook->original_path) {
            return;
        }

        $previousPath = $ebook->original_path;
        $ebook->setOriginalPath($path);

        ProcessEbookPdf::dispatch($ebook, $previousPath);
    }

    private function normalizePath(mixed $value): ?string
    {
        if (is_array($value)) {
            $value = end($value);
        }

        return is_string($value) && $value !== '' ? $value : null;
    }

    private function deletePreviousCover(): void
    {
        $ebook = $this->ebook();

        if (! $ebook instanceof Ebook) {
            return;
        }

        if ($this->previousCoverPath === null || $this->previousCoverPath === $ebook->cover_path) {
            return;
        }

        $disk = Storage::disk(Ebook::COVER_DISK);

        if ($disk->exists($this->previousCoverPath)) {
            $disk->delete($this->previousCoverPath);
        }
    }
}
