<?php

namespace App\Http\Controllers;

use App\Models\Ebook;
use App\Models\Favorite;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

final class LibraryController extends Controller
{
    /**
     * Apresenta a biblioteca privada do leitor com os seus favoritos.
     *
     * Nunca são listados favoritos de outra conta nem Ebooks despublicados.
     */
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Favorite::class);

        $user = $request->user();

        if (! $user instanceof User) {
            abort(403);
        }

        $favorites = Favorite::query()
            ->where('user_id', $user->id)
            ->with('ebook')
            ->latest('id')
            ->get()
            ->map(fn (Favorite $favorite): ?Ebook => $favorite->ebook)
            ->filter(fn (?Ebook $ebook): bool => $ebook instanceof Ebook && $ebook->isPublished())
            ->values()
            ->map(fn (Ebook $ebook): array => [
                'slug' => $ebook->slug,
                'title' => $ebook->title,
                'summary' => $this->summary($ebook->description),
                'cover_url' => $this->coverUrl($ebook),
                'page_count' => $ebook->page_count,
                'url' => route('biblioteca.show', $ebook),
                'store_url' => route('favorites.store', $ebook),
                'remove_url' => route('favorites.destroy', $ebook),
            ])
            ->all();

        return Inertia::render('Library/Index', [
            'favorites' => $favorites,
            'catalog_url' => route('biblioteca.index'),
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
