<?php

namespace App\Services\Reading;

use App\Enums\MedalType;
use App\Models\Medal;
use App\Models\PageRead;
use App\Models\Streak;
use App\Models\User;
use App\Models\UserMedal;
use Carbon\CarbonImmutable;
use Illuminate\Support\Carbon;

/**
 * Prepara o estado de leitura mostrado na biblioteca, no painel do leitor e na
 * estante de medalhas. Não calcula sequências nem atribui medalhas: apenas lê
 * o que os serviços de leitura já gravaram.
 */
final class RhythmPresenter
{
    public function __construct(private readonly ReadingRules $rules) {}

    /**
     * @return array{
     *     pages_today: int,
     *     pages_target: int,
     *     today_counts: bool,
     *     current_streak: int,
     *     longest_streak: int,
     *     total_pages: int,
     *     earned_count: int,
     *     total_medals: int,
     *     grace: array{available: bool, used_week: string|null, visible: bool},
     *     medals: array<int, array<string, mixed>>
     * }
     */
    public function present(User $user, ?CarbonImmutable $today = null): array
    {
        $today ??= PageRead::dayFor(now());
        $target = $this->rules->pagesPerDay();
        $pagesToday = $user->pageReads()
            ->forDay($today->toDateString())
            ->count();
        $streak = Streak::query()->where('user_id', $user->id)->first() ?? new Streak;
        $current = $streak->current_streak;
        $longest = $streak->longest_streak;
        $totalPages = $user->pageReads()->count();
        $graceUsed = $streak->last_grace_day !== null
            && $this->sameWeek($streak->last_grace_day, $today);
        $medals = $this->medals($user, $current, $totalPages);

        return [
            'pages_today' => $pagesToday,
            'pages_target' => $target,
            'today_counts' => $pagesToday >= $target,
            'current_streak' => $current,
            'longest_streak' => $longest,
            'total_pages' => $totalPages,
            'earned_count' => count(array_filter($medals, fn (array $medal): bool => $medal['earned'])),
            'total_medals' => count($medals),
            'grace' => [
                'available' => $this->rules->weeklyGraceEnabled() && ! $graceUsed,
                'used_week' => $graceUsed ? $streak->last_grace_day?->toDateString() : null,
                'visible' => $this->rules->showGrace(),
            ],
            'medals' => $medals,
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function medals(User $user, int $currentStreak, int $totalPages): array
    {
        $earned = UserMedal::query()
            ->where('user_id', $user->id)
            ->get()
            ->keyBy('medal_id');
        $completedBooks = $user->readingProgresses()
            ->whereNotNull('completed_at')
            ->count();

        return Medal::query()
            ->get()
            ->sortBy(fn (Medal $medal): string => $this->sortKey($medal))
            ->map(function (Medal $medal) use ($earned, $currentStreak, $totalPages, $completedBooks): array {
                $current = match ($medal->code) {
                    'volume_first_page' => $totalPages >= 1 ? 1 : 0,
                    'volume_first_book' => $completedBooks >= 1 ? 1 : 0,
                    default => $medal->type === MedalType::Sequencia ? $currentStreak : $totalPages,
                };
                $target = $medal->threshold;
                $userMedal = $earned->get($medal->id);

                return [
                    'code' => $medal->code,
                    'name' => $medal->name,
                    'type' => $medal->type->value,
                    'icon' => $medal->icon,
                    'threshold' => $target,
                    'earned' => $userMedal !== null,
                    'earned_at' => $userMedal?->earned_at?->toIso8601String(),
                    'current' => $target === null ? 0 : min($current, $target),
                    'target' => $target,
                ];
            })
            ->values()
            ->all();
    }

    private function sortKey(Medal $medal): string
    {
        // A ordem do desenho (#104, ecrãs 1 e 6): primeira página, medalhas de
        // sequência, primeiro livro e, por fim, volume. A faixa do ritmo e a
        // estante mantêm a mesma ordem.
        $priority = match ($medal->code) {
            'volume_first_page' => '0',
            'volume_first_book' => '2',
            default => $medal->type === MedalType::Sequencia ? '1' : '3',
        };

        return $priority.str_pad((string) ($medal->threshold ?? 0), 4, '0', STR_PAD_LEFT);
    }

    private function sameWeek(Carbon $left, CarbonImmutable $right): bool
    {
        $leftDate = CarbonImmutable::parse(
            $left->toDateString(),
            PageRead::TIMEZONE,
        );

        return $leftDate->isoWeek() === $right->isoWeek()
            && $leftDate->isoWeekYear() === $right->isoWeekYear();
    }
}
