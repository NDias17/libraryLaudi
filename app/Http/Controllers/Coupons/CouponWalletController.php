<?php

declare(strict_types=1);

namespace App\Http\Controllers\Coupons;

use App\Enums\CouponStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Coupon;
use App\Models\User;
use App\Notifications\Coupons\CouponIssued;
use App\Support\PublicSiteData;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class CouponWalletController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $user = $request->user();

        abort_unless($user instanceof User && $user->role === UserRole::Leitor, 403);

        $owned = array_fill_keys(
            $user->purchases()->approved()->pluck('ebook_id')->all(),
            true,
        );

        $coupons = $user->coupons()
            ->with('ebook')
            ->get();

        $available = $coupons
            ->filter(fn (Coupon $coupon): bool => $this->state($coupon, $owned) === 'available')
            ->sortBy(fn (Coupon $coupon): int => $coupon->valid_until?->getTimestamp() ?? 0)
            ->values();

        $reserved = $coupons
            ->filter(fn (Coupon $coupon): bool => $this->state($coupon, $owned) === 'reserved')
            ->sortByDesc(fn (Coupon $coupon): int => $coupon->reserved_at?->getTimestamp() ?? 0)
            ->values();

        $history = $coupons
            ->filter(fn (Coupon $coupon): bool => in_array(
                $this->state($coupon, $owned),
                ['used', 'expired', 'owned'],
                true,
            ))
            ->sortByDesc(fn (Coupon $coupon): int => ($coupon->used_at ?? $coupon->valid_until)?->getTimestamp() ?? 0)
            ->values();

        $unread = $user->unreadNotifications()
            ->where('type', CouponIssued::class);
        $inboxItems = (clone $unread)
            ->latest()
            ->limit(5)
            ->get()
            ->map(fn ($notification): array => [
                'id' => $notification->id,
                'title' => $notification->data['title'] ?? 'Novo cupão',
                'body' => $notification->data['body'] ?? '',
                'url' => $notification->data['url'] ?? route('coupons.index'),
                'created_at' => $notification->created_at?->toIso8601String(),
            ])
            ->all();
        $unreadCount = (clone $unread)->count();

        if ($inboxItems !== []) {
            $user->unreadNotifications()
                ->whereIn('id', array_column($inboxItems, 'id'))
                ->update(['read_at' => now()]);
        }

        return Inertia::render('Coupons/Index', [
            'wallet' => [
                'available' => $available
                    ->map(fn (Coupon $coupon): array => $this->present($coupon, $owned))
                    ->all(),
                'reserved' => $reserved
                    ->map(fn (Coupon $coupon): array => $this->present($coupon, $owned))
                    ->all(),
                'history' => $history
                    ->map(fn (Coupon $coupon): array => $this->present($coupon, $owned))
                    ->all(),
                'counts' => [
                    'available' => $available->count(),
                    'reserved' => $reserved->count(),
                    'history' => $history->count(),
                ],
            ],
            'inbox' => [
                'unread_count' => $unreadCount,
                'items' => $inboxItems,
            ],
            'urls' => [
                'catalog' => route('biblioteca.index'),
                'library' => route('library.index'),
                'dashboard' => route('dashboard'),
            ],
        ]);
    }

    /**
     * @param  array<int, bool>  $owned
     */
    private function state(Coupon $coupon, array $owned): string
    {
        if ($coupon->status === CouponStatus::Usado) {
            return 'used';
        }

        if ($coupon->status === CouponStatus::Reservado) {
            return 'reserved';
        }

        if (isset($owned[$coupon->ebook_id])) {
            return 'owned';
        }

        if ($coupon->isExpired()) {
            return 'expired';
        }

        return 'available';
    }

    /**
     * @param  array<int, bool>  $owned
     * @return array<string, mixed>
     */
    private function present(Coupon $coupon, array $owned): array
    {
        $ebook = $coupon->ebook;
        $state = $this->state($coupon, $owned);

        return [
            'id' => $coupon->id,
            'code' => $coupon->code,
            'percentage' => $coupon->percentage,
            'state' => $state,
            'state_label' => match ($state) {
                'available' => 'Disponível',
                'reserved' => 'Reservado',
                'used' => 'Usado',
                'expired' => 'Expirado',
                'owned' => 'Já tens este Ebook',
                default => 'Indisponível',
            },
            'valid_until' => $coupon->valid_until?->toIso8601String(),
            'valid_until_label' => $coupon->valid_until
                ?->copy()
                ->timezone('Africa/Luanda')
                ->format('d/m/Y'),
            'used_at' => $coupon->used_at?->toIso8601String(),
            'used_at_label' => $coupon->used_at
                ?->copy()
                ->timezone('Africa/Luanda')
                ->format('d/m/Y'),
            'purchase_url' => $coupon->purchase_id !== null
                ? route('purchases.show', $coupon->purchase_id)
                : null,
            'ebook' => [
                'title' => $ebook->title,
                'slug' => $ebook->slug,
                'cover_url' => PublicSiteData::imageUrl($ebook->cover_path),
                'url' => $ebook->isPublished()
                    ? route('biblioteca.show', $ebook)
                    : null,
            ],
        ];
    }
}
