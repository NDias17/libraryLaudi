<?php

namespace App\Services\Reviews;

use App\Models\Ebook;
use App\Models\Purchase;
use App\Models\Review;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

final class ReviewPresenter
{
    public function __construct(private readonly ReviewEligibility $eligibility) {}

    /**
     * @return array{count: int, average: string|null}
     */
    public function summaryFor(Ebook $ebook): array
    {
        return $this->summariesFor(collect([$ebook]))[$ebook->id]
            ?? ['count' => 0, 'average' => null];
    }

    /**
     * Agregados por Ebook para evitar uma consulta por cartão.
     *
     * @param  Collection<int, Ebook>  $ebooks
     * @return array<int, array{count: int, average: string|null}>
     */
    public function summariesFor(Collection $ebooks): array
    {
        if ($ebooks->isEmpty()) {
            return [];
        }

        $rows = Review::query()
            ->whereIn('ebook_id', $ebooks->pluck('id')->all())
            ->visible()
            ->selectRaw('ebook_id, COUNT(*) as aggregate_count, AVG(rating) as aggregate_average')
            ->groupBy('ebook_id')
            ->get()
            ->keyBy('ebook_id');

        return $ebooks
            ->mapWithKeys(function (Ebook $ebook) use ($rows): array {
                $row = $rows->get($ebook->id);
                $count = (int) ($row?->getAttribute('aggregate_count') ?? 0);
                $average = $row?->getAttribute('aggregate_average');

                return [
                    $ebook->id => [
                        'count' => $count,
                        'average' => $count > 0 && $average !== null
                            ? number_format((float) $average, 1, ',', '')
                            : null,
                    ],
                ];
            })
            ->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function landingTestimonials(int $limit = 3): array
    {
        $reviews = Review::query()
            ->visible()
            ->whereNotNull('comment')
            ->whereHas('ebook', fn (Builder $query) => $query->published())
            ->with(['user', 'ebook'])
            ->latest()
            ->limit($limit)
            ->get();

        if ($reviews->isEmpty()) {
            return [];
        }

        $verified = Purchase::query()
            ->whereIn('ebook_id', $reviews->pluck('ebook_id')->unique()->all())
            ->whereIn('user_id', $reviews->pluck('user_id')->unique()->all())
            ->approved()
            ->get()
            ->keyBy(fn (Purchase $purchase): string => $purchase->ebook_id.'-'.$purchase->user_id);

        return $reviews->map(fn (Review $review): array => [
            'id' => $review->id,
            'rating' => $review->rating,
            'comment' => $review->comment,
            'public_name' => $this->publicName($review->user->name ?? 'Leitora'),
            'ebook_title' => $review->ebook->title,
            'ebook_url' => route('biblioteca.show', $review->ebook),
            'verified' => $verified->has($review->ebook_id.'-'.$review->user_id),
        ])->all();
    }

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

        $summary = $this->summaryFor($ebook);
        $count = $summary['count'];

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
            'summary' => $summary,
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
