<?php

namespace App\Services\Reading;

use App\Models\Ebook;
use App\Models\PageRead;
use App\Models\Streak;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

/**
 * Regista uma página lida e devolve o estado do ritmo para o leitor.
 *
 * O servidor não prova a visibilidade da página; garante que passou o tempo
 * mínimo desde o registo anterior, deduplica por dia e serializa pedidos
 * simultâneos do mesmo leitor.
 */
final class PageReadRecorder
{
    public function __construct(
        private readonly ReadingRules $rules,
        private readonly StreakTracker $tracker,
        private readonly ReadingSession $sessions,
        private readonly MedalAwarder $awarder,
    ) {}

    /**
     * @return array{
     *     pages_today: int,
     *     pages_target: int,
     *     today_counts: bool,
     *     current_streak: int,
     *     longest_streak: int,
     *     grace: array{available: bool, used_week: string|null},
     *     new_medals: array<int, array<string, mixed>>,
     *     counted: bool
     * }
     */
    public function record(User $user, Ebook $ebook, int $page, CarbonImmutable $today): array
    {
        $lock = Cache::lock("reading:page:{$user->id}", 10);
        $counted = false;

        if (! $lock->get()) {
            return $this->state($user, $today, false);
        }

        try {
            $alreadyRead = PageRead::query()
                ->where('user_id', $user->id)
                ->where('ebook_id', $ebook->id)
                ->where('page', $page)
                ->forDay($today->toDateString())
                ->exists();

            if (! $alreadyRead) {
                $visibleFor = $this->sessions->visibleFor($user, $ebook, $page);

                if ($visibleFor === null || $visibleFor < $this->rules->secondsPerPage()) {
                    return $this->state($user, $today, false);
                }

                if ($this->tooSoon($user)) {
                    return $this->state($user, $today, false);
                }

                PageRead::query()->create([
                    'user_id' => $user->id,
                    'ebook_id' => $ebook->id,
                    'page' => $page,
                    'day' => $today->toDateString(),
                ]);

                $this->sessions->forget($user, $ebook, $page);
                $counted = true;
            }
        } finally {
            $lock->release();
        }

        $state = $this->state($user, $today, $counted);

        if ($state['today_counts']) {
            $this->tracker->track($user, $today, $this->rules->weeklyGraceEnabled());

            $state = $this->state($user, $today, $counted);
        }

        if ($counted) {
            $state['new_medals'] = $this->awarder->award($user, $state['today_counts']);
        }

        return $state;
    }

    private function tooSoon(User $user): bool
    {
        $lastRead = $user->pageReads()->latest('created_at')->first();

        if ($lastRead === null) {
            return false;
        }

        $elapsed = now()->getTimestamp() - $lastRead->created_at->getTimestamp();

        return $elapsed < $this->rules->secondsPerPage();
    }

    /**
     * @return array{
     *     pages_today: int,
     *     pages_target: int,
     *     today_counts: bool,
     *     current_streak: int,
     *     longest_streak: int,
     *     grace: array{available: bool, used_week: string|null},
     *     new_medals: array<int, array<string, mixed>>,
     *     counted: bool
     * }
     */
    private function state(User $user, CarbonImmutable $today, bool $counted): array
    {
        $target = $this->rules->pagesPerDay();
        $pagesToday = $user->pageReads()->forDay($today->toDateString())->count();
        $streak = Streak::query()->firstOrNew(['user_id' => $user->id]);
        $graceUsed = $streak->last_grace_day !== null
            && $this->sameWeek($streak->last_grace_day, $today);

        return [
            'pages_today' => $pagesToday,
            'pages_target' => $target,
            'today_counts' => $pagesToday >= $target,
            'current_streak' => $streak->current_streak,
            'longest_streak' => $streak->longest_streak,
            'grace' => [
                'available' => $this->rules->weeklyGraceEnabled() && ! $graceUsed,
                'used_week' => $graceUsed ? $streak->last_grace_day?->toDateString() : null,
            ],
            'new_medals' => [],
            // `false` quando o pedido foi aceite mas ignorado (página
            // repetida, intervalo mínimo ou marcador em falta). O cliente não
            // deve confirmar uma contagem que não aconteceu.
            'counted' => $counted,
        ];
    }

    private function sameWeek(CarbonImmutable|Carbon $left, CarbonImmutable $right): bool
    {
        $leftDate = CarbonImmutable::parse(
            $left->toDateString(),
            PageRead::TIMEZONE,
        );

        return $leftDate->isoWeek() === $right->isoWeek()
            && $leftDate->isoWeekYear() === $right->isoWeekYear();
    }
}
