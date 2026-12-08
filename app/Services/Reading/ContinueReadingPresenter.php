<?php

namespace App\Services\Reading;

use App\Models\Ebook;
use App\Models\ReadingProgress;
use App\Models\User;
use Illuminate\Support\Facades\Storage;

/**
 * Prepara o livro «Continuar a ler» da biblioteca e do dashboard. Só considera
 * Ebooks publicados e nunca lê progresso de outra conta.
 */
final class ContinueReadingPresenter
{
    public function __construct(private readonly ReadingProgressPresenter $progressPresenter) {}

    /**
     * @return array{title: string, cover_url: string|null, progress: array<string, mixed>}|null
     */
    public function present(User $user): ?array
    {
        $continueReading = ReadingProgress::query()
            ->where('user_id', $user->id)
            ->with('ebook')
            ->latest('updated_at')
            ->get()
            ->first(fn (ReadingProgress $progress): bool => $progress->ebook instanceof Ebook
                && $progress->ebook->isPublished());

        if (
            ! $continueReading instanceof ReadingProgress
            || ! $continueReading->ebook instanceof Ebook
        ) {
            return null;
        }

        return [
            'title' => $continueReading->ebook->title,
            'cover_url' => $this->coverUrl($continueReading->ebook),
            'progress' => $this->progressPresenter->present(
                $continueReading,
                $continueReading->ebook,
                $continueReading->ebook->effectivePageCount(),
            ),
        ];
    }

    public function coverUrl(Ebook $ebook): ?string
    {
        $path = $ebook->cover_path;

        if ($path === null || trim($path) === '') {
            return null;
        }

        return Storage::disk(Ebook::COVER_DISK)->url($path);
    }
}
