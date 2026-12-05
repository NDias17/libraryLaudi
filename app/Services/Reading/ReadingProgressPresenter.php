<?php

namespace App\Services\Reading;

use App\Models\Ebook;
use App\Models\ReadingProgress;

final class ReadingProgressPresenter
{
    /**
     * @return array{
     *     last_page: int,
     *     page_count: int,
     *     percentage: int,
     *     completed: bool,
     *     reader_url: string
     * }
     */
    public function present(
        ReadingProgress $progress,
        Ebook $ebook,
        ?int $pageCount = null,
    ): array {
        $pageCount = max($pageCount ?? $ebook->effectivePageCount(), 1);
        $lastPage = max(1, min($progress->last_page, $pageCount));
        $completed = $progress->isCompleted();

        return [
            'last_page' => $lastPage,
            'page_count' => $pageCount,
            'percentage' => (int) round($lastPage / $pageCount * 100),
            'completed' => $completed,
            'reader_url' => route('leitor.show', [$ebook, $completed ? 1 : $lastPage]),
        ];
    }
}
