<?php

namespace App\Observers;

use App\Models\ReadingProgress;
use App\Services\Reading\MedalAwarder;

final class ReadingProgressObserver
{
    public function saved(ReadingProgress $progress): void
    {
        if ($progress->completed_at === null) {
            return;
        }

        app(MedalAwarder::class)->awardFirstBook($progress->user);
    }
}
