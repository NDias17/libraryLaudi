<?php

namespace App\Services\Reading;

use App\Models\PageRead;
use App\Models\ReadingSetting;
use Illuminate\Support\Carbon;

final class ReadingRules
{
    private ?ReadingSetting $settings = null;

    private bool $loaded = false;

    public function pagesPerDay(): int
    {
        return max(1, $this->effective()['pages_per_day']);
    }

    public function secondsPerPage(): int
    {
        return max(1, $this->effective()['seconds_per_page']);
    }

    public function weeklyGraceEnabled(): bool
    {
        return $this->effective()['weekly_grace_enabled'];
    }

    public function showGrace(): bool
    {
        return $this->effective()['show_grace'];
    }

    /**
     * Valores efectivos, já com as alterações pendentes aplicadas.
     *
     * @return array{
     *     pages_per_day: int,
     *     seconds_per_page: int,
     *     weekly_grace_enabled: bool,
     *     show_grace: bool
     * }
     */
    public function effective(): array
    {
        $settings = $this->settings();

        if ($settings === null) {
            return [
                'pages_per_day' => (int) config('reading.pages_per_day', 5),
                'seconds_per_page' => (int) config('reading.seconds_per_page', 5),
                'weekly_grace_enabled' => (bool) config('reading.weekly_grace_enabled', true),
                'show_grace' => (bool) config('reading.show_grace', true),
            ];
        }

        $this->applyPending($settings);

        return [
            'pages_per_day' => $settings->pages_per_day,
            'seconds_per_page' => $settings->seconds_per_page,
            'weekly_grace_enabled' => $settings->weekly_grace_enabled,
            'show_grace' => $settings->show_grace,
        ];
    }

    private function settings(): ?ReadingSetting
    {
        if (! $this->loaded) {
            $this->settings = ReadingSetting::current();
            $this->loaded = true;
        }

        return $this->settings;
    }

    private function applyPending(ReadingSetting $settings): void
    {
        if ($settings->pending_apply_from === null) {
            return;
        }

        $today = PageRead::dayFor(now())->toDateString();

        if ($today < Carbon::parse($settings->pending_apply_from)->toDateString()) {
            return;
        }

        if ($settings->pending_pages_per_day !== null) {
            $settings->pages_per_day = $settings->pending_pages_per_day;
        }

        if ($settings->pending_weekly_grace_enabled !== null) {
            $settings->weekly_grace_enabled = $settings->pending_weekly_grace_enabled;
        }

        $settings->pending_pages_per_day = null;
        $settings->pending_weekly_grace_enabled = null;
        $settings->pending_apply_from = null;
        $settings->save();
    }
}
