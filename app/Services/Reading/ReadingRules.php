<?php

namespace App\Services\Reading;

final class ReadingRules
{
    public function pagesPerDay(): int
    {
        return max(1, (int) config('reading.pages_per_day', 5));
    }

    public function secondsPerPage(): int
    {
        return max(1, (int) config('reading.seconds_per_page', 5));
    }

    public function weeklyGraceEnabled(): bool
    {
        return (bool) config('reading.weekly_grace_enabled', true);
    }

    public function showGrace(): bool
    {
        return (bool) config('reading.show_grace', true);
    }
}
