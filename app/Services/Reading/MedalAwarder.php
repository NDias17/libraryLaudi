<?php

namespace App\Services\Reading;

use App\Enums\MedalType;
use App\Models\Medal;
use App\Models\User;
use App\Models\UserMedal;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\QueryException;

/**
 * Atribui medalhas de sequência e volume uma única vez.
 *
 * Os limiares vivem na tabela `medals` e podem ser alterados no painel; uma
 * medalha já ganha nunca é removida nem reatribuída.
 */
final class MedalAwarder
{
    /**
     * @return array<int, array{code: string, name: string, type: string, icon: string, earned_at: string}>
     */
    public function award(User $user, bool $streakCountsToday): array
    {
        $medals = [];

        if ($streakCountsToday) {
            $medals = array_merge($medals, $this->awardSequence($user));
        }

        $medals = array_merge($medals, $this->awardVolume($user));

        return $this->present($medals);
    }

    public function awardFirstBook(User $user): ?Medal
    {
        if (! $user->readingProgresses()->whereNotNull('completed_at')->exists()) {
            return null;
        }

        $medal = Medal::query()->where('code', 'volume_first_book')->first();

        if ($medal === null) {
            return null;
        }

        return $this->awardMedal($user, $medal);
    }

    /**
     * @return array<int, Medal>
     */
    private function awardSequence(User $user): array
    {
        $streak = $user->streak()->first();

        if ($streak === null || $streak->current_streak < 1) {
            return [];
        }

        $medals = Medal::query()
            ->ofType(MedalType::Sequencia)
            ->whereNotNull('threshold')
            ->where('threshold', '<=', $streak->current_streak)
            ->orderBy('threshold')
            ->get();

        return $this->awardEach($user, $medals);
    }

    /**
     * @return array<int, Medal>
     */
    private function awardVolume(User $user): array
    {
        $total = $user->pageReads()->count();
        $medals = [];

        if ($total >= 1) {
            $firstPage = Medal::query()->where('code', 'volume_first_page')->first();

            if ($firstPage !== null) {
                $earned = $this->awardMedal($user, $firstPage);

                if ($earned !== null) {
                    $medals[] = $earned;
                }
            }
        }

        $firstBook = $this->awardFirstBook($user);

        if ($firstBook !== null) {
            $medals[] = $firstBook;
        }

        $thresholdMedals = Medal::query()
            ->ofType(MedalType::Volume)
            ->whereNotNull('threshold')
            ->where('threshold', '<=', $total)
            ->orderBy('threshold')
            ->get();

        return array_merge($medals, $this->awardEach($user, $thresholdMedals));
    }

    /**
     * @param  Collection<int, Medal>  $medals
     * @return array<int, Medal>
     */
    private function awardEach(User $user, $medals): array
    {
        $awarded = [];

        foreach ($medals as $medal) {
            $earned = $this->awardMedal($user, $medal);

            if ($earned !== null) {
                $awarded[] = $earned;
            }
        }

        return $awarded;
    }

    private function awardMedal(User $user, Medal $medal): ?Medal
    {
        try {
            $userMedal = UserMedal::query()->firstOrCreate(
                [
                    'user_id' => $user->id,
                    'medal_id' => $medal->id,
                ],
                ['earned_at' => now()],
            );
        } catch (QueryException) {
            // Outro pedido ganhou a corrida; a medalha já existe.
            return null;
        }

        return $userMedal->wasRecentlyCreated ? $medal : null;
    }

    /**
     * @param  array<int, Medal>  $medals
     * @return array<int, array{code: string, name: string, type: string, icon: string, earned_at: string}>
     */
    private function present(array $medals): array
    {
        $seen = [];
        $presented = [];

        foreach ($medals as $medal) {
            if (isset($seen[$medal->id])) {
                continue;
            }

            $seen[$medal->id] = true;
            $presented[] = [
                'code' => $medal->code,
                'name' => $medal->name,
                'type' => $medal->type->value,
                'icon' => $medal->icon,
                'earned_at' => now()->toIso8601String(),
            ];
        }

        return $presented;
    }
}
