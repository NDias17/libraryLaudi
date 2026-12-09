<?php

namespace App\Services\Reviews;

use App\Models\Ebook;
use App\Models\Purchase;
use App\Models\Review;
use App\Models\User;

final class ReviewPresenter
{
    public function __construct(private readonly ReviewEligibility $eligibility) {}

    /**
     * @return array<string, mixed>
     */
    public function forBook(Ebook $ebook, ?User $user, int $page = 1): array
    {
        $page = max(1, $page);
        $perPage = 10;

        $visible = Review::query()
            ->where('ebook_id', $ebook->id)
            ->visible()
            ->with('user')
            ->latest()
            ->forPage($page, $perPage)
            ->get();

        $count = Review::query()
            ->where('ebook_id', $ebook->id)
            ->visible()
            ->count();
        $average = $count > 0
            ? (float) Review::query()->where('ebook_id', $ebook->id)->visible()->avg('rating')
            : null;

        $verifiedIds = Purchase::query()
            ->where('ebook_id', $ebook->id)
            ->whereIn('user_id', $visible->pluck('user_id')->all())
            ->approved()
            ->pluck('user_id')
            ->all();

        $items = $visible->map(fn (Review $review): array => [
            'id' => $review->id,
            'rating' => $review->rating,
            'comment' => $review->comment,
            'public_name' => $this->publicName($review->user->name ?? 'Leitora'),
            'created_at' => $review->created_at?->format('d/m/Y') ?? '',
            'verified' => in_array($review->user_id, $verifiedIds, true),
        ])->all();

        $own = $user instanceof User
            ? Review::query()->where('user_id', $user->id)->where('ebook_id', $ebook->id)->first()
            : null;

        return [
            'summary' => [
                'count' => $count,
                'average' => $average === null ? null : number_format($average, 1, ',', ''),
            ],
            'items' => $items,
            'page' => $page,
            'has_more' => $count > $page * $perPage,
            'next_url' => $count > $page * $perPage
                ? route('biblioteca.show', $ebook).'?reviews_page='.($page + 1)
                : null,
            'own' => $own instanceof Review ? [
                'id' => $own->id,
                'rating' => $own->rating,
                'comment' => $own->comment,
                'hidden' => ! $own->isVisible(),
                'hidden_reason' => $own->hidden_reason,
                'update_url' => route('reviews.update', $own),
                'delete_url' => route('reviews.destroy', $own),
            ] : null,
            'can_review' => $user instanceof User && $this->eligibility->isEligible($user, $ebook),
            'verified' => $user instanceof User && $this->eligibility->hasApprovedPurchase($user, $ebook),
            'public_name' => $user instanceof User ? $this->publicName($user->name) : null,
            'store_url' => route('reviews.store', $ebook),
            'login_url' => route('login', ['redirect' => route('biblioteca.show', $ebook, false)]),
        ];
    }

    private function publicName(string $name): string
    {
        $name = trim($name);

        if ($name === '') {
            return 'Leitora';
        }

        return explode(' ', $name)[0];
    }
}
