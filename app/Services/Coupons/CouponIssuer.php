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
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Throwable;

/**
 * Congela a elegibilidade na publicação e emite os cupões depois.
 *
 * O snapshot guarda as regras activas e os leitores elegíveis no instante da
 * primeira publicação. O job usa esse snapshot, por isso medalhas, regras ou
 * compras posteriores não alteram a emissão. A emissão é idempotente pela
 * unicidade (leitor, Ebook) e só é marcada como concluída quando corre com o
 * Ebook publicado.
 */
final class CouponIssuer
{
    public function capture(Ebook $ebook): void
    {
        if ($ebook->coupons_issued_at !== null || $ebook->coupon_snapshot !== null) {
            return;
        }

        $publishedAt = $ebook->first_published_at;

        if (! $publishedAt instanceof Carbon) {
            return;
        }

        $rules = $this->activeRules();
        $readers = [];

        if ($rules->isNotEmpty()) {
            User::query()
                ->where('role', UserRole::Leitor->value)
                ->whereHas('userMedals.medal', function (Builder $query): void {
                    $query->where('type', MedalType::Sequencia->value)
                        ->whereNotNull('threshold');
                })
                ->with(['userMedals.medal'])
                ->orderBy('id')
                ->chunkById(200, function (Collection $users) use (&$readers, $rules, $ebook, $publishedAt): void {
                    foreach ($users as $user) {
                        if (! $user instanceof User) {
                            continue;
                        }

                        $rule = $this->ruleFor($user, $rules, $publishedAt);

                        if (! $rule instanceof CouponRule) {
                            continue;
                        }

                        if ($user->purchases()->where('ebook_id', $ebook->id)->approved()->exists()) {
                            continue;
                        }

                        $readers[] = [
                            'user_id' => $user->id,
                            'rule_id' => $rule->id,
                            'percentage' => $rule->percentage,
                            'valid_days' => $rule->valid_days,
                        ];
                    }
                });
        }

        $ebook->forceFill([
            'coupon_snapshot' => [
                'captured_at' => now()->toIso8601String(),
                'published_at' => $publishedAt->toIso8601String(),
                'rules' => $rules
                    ->map(fn (CouponRule $rule): array => [
                        'rule_id' => $rule->id,
                        'percentage' => $rule->percentage,
                        'valid_days' => $rule->valid_days,
                        'minimum_threshold' => $rule->minimumMedal->threshold,
                    ])
                    ->values()
                    ->all(),
                'readers' => $readers,
            ],
        ])->save();
    }

    public function issueFor(Ebook $ebook): int
    {
        if (! $ebook->isPublished() || $ebook->first_published_at === null) {
            return 0;
        }

        if ($ebook->coupons_issued_at !== null) {
            return 0;
        }

        $snapshot = $ebook->coupon_snapshot;

        if (! is_array($snapshot) || ! is_array($snapshot['readers'] ?? null)) {
            return 0;
        }

        $validFrom = $ebook->first_published_at;
        $created = 0;

        foreach ($snapshot['readers'] as $reader) {
            $userId = (int) ($reader['user_id'] ?? 0);
            $ruleId = (int) ($reader['rule_id'] ?? 0);
            $percentage = (int) ($reader['percentage'] ?? 0);
            $validDays = (int) ($reader['valid_days'] ?? 0);

            if (
                $userId < 1
                || $ruleId < 1
                || $percentage < 1
                || $percentage > 100
                || $validDays < 1
            ) {
                continue;
            }

            $coupon = Coupon::query()->firstOrCreate(
                [
                    'user_id' => $userId,
                    'ebook_id' => $ebook->id,
                ],
                [
                    'coupon_rule_id' => $ruleId,
                    'code' => $this->nextCode(),
                    'percentage' => $percentage,
                    'valid_from' => $validFrom,
                    'valid_until' => $validFrom->copy()->addDays($validDays),
                ],
            );

            if (! $coupon->wasRecentlyCreated) {
                continue;
            }

            $created++;

            try {
                User::query()->find($userId)?->notify(new CouponIssued($coupon));
            } catch (Throwable $exception) {
                // O cupão e a carteira continuam válidos; a falha fica registada.
                report($exception);
            }
        }

        $ebook->forceFill(['coupons_issued_at' => now()])->save();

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
    private function ruleFor(User $user, Collection $rules, Carbon $publishedAt): ?CouponRule
    {
        $highest = $user->userMedals
            ->filter(function (UserMedal $userMedal) use ($publishedAt): bool {
                return $userMedal->earned_at !== null
                    && $userMedal->earned_at->lessThanOrEqualTo($publishedAt)
                    && $userMedal->medal instanceof Medal
                    && $userMedal->medal->type === MedalType::Sequencia
                    && $userMedal->medal->threshold !== null;
            })
            ->max(fn (UserMedal $userMedal): int => (int) $userMedal->medal?->threshold);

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
