<?php

namespace App\Http\Controllers;

use App\Models\Ebook;
use App\Models\Favorite;
use App\Models\ReadingProgress;
use App\Models\User;
use App\Services\Reading\ReadingProgressPresenter;
use App\Services\Reading\RhythmPresenter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

final class LibraryController extends Controller
{
    public function __construct(
        private readonly ReadingProgressPresenter $progressPresenter,
        private readonly RhythmPresenter $rhythm,
    ) {}

    /**
     * Apresenta a biblioteca privada do leitor com favoritos e progresso.
     *
     * Nunca são listados favoritos ou progresso de outra conta, nem Ebooks
     * despublicados.
     */
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Favorite::class);

        $user = $request->user();

        if (! $user instanceof User) {
            abort(403);
        }

        $progressByEbook = ReadingProgress::query()
            ->where('user_id', $user->id)
            ->get()
            ->keyBy('ebook_id');

        $continueReading = ReadingProgress::query()
            ->where('user_id', $user->id)
            ->with(['ebook' => fn ($query) => $query->withMax('pages as pages_max_number', 'number')])
            ->latest('updated_at')
            ->get()
            ->first(fn (ReadingProgress $progress): bool => $progress->ebook instanceof Ebook
                && $progress->ebook->isPublished());

        $continueReadingPayload = null;

        if (
            $continueReading instanceof ReadingProgress
            && $continueReading->ebook instanceof Ebook
        ) {
            $continueReadingPayload = [
                'title' => $continueReading->ebook->title,
                'cover_url' => $this->coverUrl($continueReading->ebook),
                'progress' => $this->progressPresenter->present(
                    $continueReading,
                    $continueReading->ebook,
                    $continueReading->ebook->effectivePageCount(),
                ),
            ];
        }

        $favorites = Favorite::query()
            ->where('user_id', $user->id)
            ->with(['ebook' => fn ($query) => $query->withMax('pages as pages_max_number', 'number')])
            ->latest('id')
            ->get()
            ->map(fn (Favorite $favorite): ?Ebook => $favorite->ebook)
            ->filter(fn (?Ebook $ebook): bool => $ebook instanceof Ebook && $ebook->isPublished())
            ->values()
            ->map(function (Ebook $ebook) use ($progressByEbook): array {
                $progress = $progressByEbook->get($ebook->id);
                $pageCount = $ebook->effectivePageCount();

                return [
                    'slug' => $ebook->slug,
                    'title' => $ebook->title,
                    'summary' => $this->summary($ebook->description),
                    'cover_url' => $this->coverUrl($ebook),
                    'page_count' => $pageCount,
                    'url' => route('biblioteca.show', $ebook),
                    'store_url' => route('favorites.store', $ebook),
                    'remove_url' => route('favorites.destroy', $ebook),
                    'progress' => $progress instanceof ReadingProgress
                        ? $this->progressPresenter->present(
                            $progress,
                            $ebook,
                            $pageCount,
                        )
                        : null,
                ];
            })
            ->all();

        return Inertia::render('Library/Index', [
            'favorites' => $favorites,
            'continue_reading' => $continueReadingPayload,
            'catalog_url' => route('biblioteca.index'),
            'rhythm' => $this->rhythm->present($user),
            'medals_url' => route('library.medals'),
        ]);
    }

    private function summary(?string $description): ?string
    {
        if ($description === null || trim($description) === '') {
            return null;
        }

        return Str::limit(Str::squish(strip_tags($description)), 160);
    }

    private function coverUrl(Ebook $ebook): ?string
    {
        $path = $ebook->cover_path;

        if ($path === null || trim($path) === '') {
            return null;
        }

        return Storage::disk(Ebook::COVER_DISK)->url($path);
    }
}
