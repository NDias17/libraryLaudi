<?php

namespace App\Http\Controllers\Reviews;

use App\Http\Controllers\Controller;
use App\Models\Ebook;
use App\Models\Review;
use App\Models\User;
use App\Services\Reviews\ReviewEligibility;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

final class ReviewController extends Controller
{
    public function __construct(private readonly ReviewEligibility $eligibility) {}

    public function store(Request $request, Ebook $ebook): RedirectResponse
    {
        abort_unless($ebook->isPublished(), 404);

        $user = $request->user();
        abort_unless($user instanceof User, 403);
        Gate::authorize('create', Review::class);

        $this->assertEligible($user, $ebook);
        $data = $this->validatedData($request);

        $review = Review::query()->firstOrNew([
            'user_id' => $user->id,
            'ebook_id' => $ebook->id,
        ]);

        if ($review->exists) {
            Gate::authorize('update', $review);
        }

        $review->fill($data)->save();

        return back()->with('success', 'A tua avaliação foi guardada.');
    }

    public function update(Request $request, Review $review): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);
        Gate::authorize('update', $review);

        $ebook = $review->ebook;
        abort_unless($ebook instanceof Ebook && $ebook->isPublished(), 404);
        $this->assertEligible($user, $ebook);

        $review->fill($this->validatedData($request))->save();

        return back()->with('success', 'A tua avaliação foi actualizada.');
    }

    public function destroy(Request $request, Review $review): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);
        Gate::authorize('delete', $review);

        $review->delete();

        return back()->with('success', 'A tua avaliação foi removida.');
    }

    /**
     * @return array{rating: int, comment: string|null}
     */
    private function validatedData(Request $request): array
    {
        $data = $request->validate([
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'comment' => [
                'nullable',
                'string',
                'max:1000',
                'regex:/^(?!.*(?:https?:\\/\\/|www\\.|(?:[a-z0-9-]+\\.)+[a-z]{2,})).*$/i',
            ],
        ], [
            'rating.required' => 'Escolhe de 1 a 5 estrelas.',
            'rating.integer' => 'Escolhe de 1 a 5 estrelas.',
            'rating.min' => 'Escolhe de 1 a 5 estrelas.',
            'rating.max' => 'Escolhe de 1 a 5 estrelas.',
            'comment.string' => 'O comentário tem de ser texto.',
            'comment.max' => 'O comentário não pode ter mais de 1 000 caracteres.',
            'comment.regex' => 'O comentário não pode conter links.',
        ]);

        $comment = trim(strip_tags((string) ($data['comment'] ?? '')));

        return [
            'rating' => (int) $data['rating'],
            'comment' => $comment === '' ? null : $comment,
        ];
    }

    private function assertEligible(User $user, Ebook $ebook): void
    {
        if (! $this->eligibility->isEligible($user, $ebook)) {
            throw ValidationException::withMessages([
                'review' => 'Lê uma amostra ou compra este Ebook para poderes avaliar.',
            ]);
        }
    }
}
