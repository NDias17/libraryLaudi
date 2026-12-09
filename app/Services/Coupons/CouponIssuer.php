<?php

declare(strict_types=1);

namespace App\Services\Coupons;

use App\Enums\MedalType;
use App\Enums\UserRole;
use App\Models\Coupon;
use App\Models\CouponRule;
use App\Models\Ebook;
use App\Models\Medal;
use App\Models\User;
use App\Models\UserMedal;
use App\Notifications\Coupons\CouponIssued;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Emite cupões na primeira publicação de um Ebook.
 *
 * A elegibilidade é uma fotografia do momento: medalhas de sequência
 * permanentes nesse instante, regra activa com o limiar mais alto já
 * alcançado, e nenhuma compra aprovada do Ebook. O processo é idempotente
 * pela unicidade (leitor, Ebook) do cupão.
 */
final class CouponIssuer
{
    public function issueFor(Ebook $ebook): int
    {
        if (! $ebook->isPublished() || $ebook->first_published_at === null) {
            return 0;
        }

        $rules = $this->activeRules();

        if ($rules->isEmpty()) {
            return 0;
        }

        $created = 0;
        $validFrom = $ebook->first_published_at;

        User::query()
            ->where('role', UserRole::Leitor->value)
            ->whereHas('userMedals.medal', function (Builder $query): void {
                $query->where('type', MedalType::Sequencia->value)
                    ->whereNotNull('threshold');
            })
            ->with(['userMedals.medal'])
            ->orderBy('id')
            ->chunkById(200, function (Collection $users) use ($ebook, $rules, $validFrom, &$created): void {
                foreach ($users as $user) {
                    if (! $user instanceof User) {
                        continue;
                    }

                    $rule = $this->ruleFor($user, $rules);

                    if (! $rule instanceof CouponRule) {
                        continue;
                    }

                    if ($user->purchases()->where('ebook_id', $ebook->id)->approved()->exists()) {
                        continue;
                    }

                    $coupon = Coupon::query()->firstOrCreate(
                        [
                            'user_id' => $user->id,
                            'ebook_id' => $ebook->id,
                        ],
                        [
                            'coupon_rule_id' => $rule->id,
                            'code' => $this->nextCode(),
                            'percentage' => $rule->percentage,
                            'valid_from' => $validFrom,
                            'valid_until' => $validFrom->copy()->addDays($rule->valid_days),
                        ],
                    );

                    if (! $coupon->wasRecentlyCreated) {
                        continue;
                    }

                    $created++;
                    $user->notify(new CouponIssued($coupon));
                }
            });

        return $created;
    }

    /**
     * @return Collection<int, CouponRule>
     */
    private function activeRules(): Collection
    {
        return CouponRule::query()
            ->where('active', true)
            ->whereBetween('percentage', [1, 100])
            ->where('valid_days', '>=', 1)
            ->whereHas('minimumMedal', function (Builder $query): void {
                $query->where('type', MedalType::Sequencia->value)
                    ->whereNotNull('threshold');
            })
            ->with('minimumMedal')
            ->get()
            ->sortByDesc(fn (CouponRule $rule): int => $rule->minimumMedal->threshold ?? 0)
            ->values();
    }

    /**
     * @param  Collection<int, CouponRule>  $rules
     */
    private function ruleFor(User $user, Collection $rules): ?CouponRule
    {
        $highest = $user->userMedals
            ->map(fn (UserMedal $userMedal): ?Medal => $userMedal->medal)
            ->filter(fn (?Medal $medal): bool => $medal instanceof Medal
                && $medal->type === MedalType::Sequencia
                && $medal->threshold !== null)
            ->max('threshold');

        if ($highest === null) {
            return null;
        }

        return $rules->first(
            fn (CouponRule $rule): bool => ($rule->minimumMedal->threshold ?? PHP_INT_MAX) <= $highest,
        );
    }

    private function nextCode(): string
    {
        do {
            $code = 'LM-'.Str::upper(Str::random(12));
        } while (Coupon::query()->where('code', $code)->exists());

        return $code;
    }
}
