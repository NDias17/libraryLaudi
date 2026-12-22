<?php

namespace App\Services\Reading;

use App\Models\PageRead;
use App\Models\Streak;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Carbon;

/**
 * Calcula a sequência de dias lidos segundo a #104.
 *
 * A folga cobre um único dia em falta por semana ISO de Luanda. O dia coberto
 * não acrescenta um dia à sequência: só evita que ela quebre.
 */
final class StreakTracker
{
    public function track(User $user, CarbonImmutable $today, bool $graceEnabled): Streak
    {
        $streak = Streak::query()->firstOrCreate(
            ['user_id' => $user->id],
            [
                'current_streak' => 0,
                'longest_streak' => 0,
            ],
        );

        $lastRead = $streak->last_read_day;

        if ($lastRead === null) {
            return $this->advance($streak, 1, $today);
        }

        $lastReadDate = CarbonImmutable::parse(
            $lastRead->toDateString(),
            PageRead::TIMEZONE,
        );

        if ($lastReadDate->toDateString() === $today->toDateString()) {
            return $streak;
        }

        $gap = (int) $lastReadDate->diffInDays($today);

        if ($gap <= 0) {
            return $streak;
        }

        if ($gap === 1) {
            return $this->advance($streak, $streak->current_streak + 1, $today);
        }

        $missingDay = $lastReadDate->addDay();

        if ($gap === 2 && $graceEnabled && ! $this->graceUsedInWeek($streak, $missingDay)) {
            $streak->last_grace_day = Carbon::instance($missingDay);

            return $this->advance($streak, $streak->current_streak + 1, $today);
        }

        // Uma falha de dois ou mais dias sem folga disponível recomeça a
        // sequência; a maior sequência nunca diminui.
        return $this->advance($streak, 1, $today);
    }

    private function advance(Streak $streak, int $current, CarbonImmutable $today): Streak
    {
        $streak->current_streak = $current;
        $streak->longest_streak = max($streak->longest_streak, $current);
        $streak->last_read_day = Carbon::instance($today);
        $streak->save();

        return $streak;
    }

    private function graceUsedInWeek(Streak $streak, CarbonImmutable $day): bool
    {
        $graceDay = $streak->last_grace_day;

        if ($graceDay === null) {
            return false;
        }

        $graceDate = CarbonImmutable::parse(
            $graceDay->toDateString(),
            PageRead::TIMEZONE,
        );

        return $graceDate->isoWeek() === $day->isoWeek()
            && $graceDate->isoWeekYear() === $day->isoWeekYear();
    }
}
