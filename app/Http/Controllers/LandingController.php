<?php

namespace App\Http\Controllers;

use App\Models\Ebook;
use App\Models\SiteContent;
use App\Services\Reviews\ReviewPresenter;
use App\Support\PublicSiteData;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

final class LandingController extends Controller
{
    public function __construct(private readonly ReviewPresenter $reviews) {}

    /**
     * Landing pública com conteúdo editável e os livros em destaque.
     */
    public function index(Request $request): Response
    {
        $content = SiteContent::values();
        $featured = $this->featuredBooks($content['landing.books.featured_slugs'] ?? []);
        $summaries = $this->reviews->summariesFor($featured);

        return Inertia::render('Welcome', [
            'site' => PublicSiteData::site($content),
            'content' => $content,
            'navigation' => PublicSiteData::navigation($request->user()),
            'featuredBooks' => $featured
                ->map(fn (Ebook $ebook): array => $this->bookCard(
                    $ebook,
                    $summaries[$ebook->id] ?? ['count' => 0, 'average' => null],
                ))
                ->all(),
            'testimonials' => $this->reviews->landingTestimonials(),
            'sampleUrl' => $featured->isNotEmpty()
                ? route('biblioteca.show', $featured->first())
                : route('biblioteca.index'),
            'media' => [
                'hero' => PublicSiteData::imageUrl($content['landing.hero.image_path'] ?? null),
                'sample' => PublicSiteData::imageUrl($content['landing.sample.image_path'] ?? null),
            ],
            'provisional' => PublicSiteData::provisional(),
        ]);
    }

    /**
     * Se os slugs não estiverem definidos, usa os três livros publicados mais
     * recentes. Slugs inexistentes ou não publicados são ignorados.
     *
     * @return Collection<int, Ebook>
     */
    private function featuredBooks(mixed $slugs): Collection
    {
        if (! is_array($slugs) || $slugs === []) {
            return $this->latestBooks();
        }

        $wanted = array_values(array_unique(array_filter(
            $slugs,
            fn (mixed $slug): bool => is_string($slug) && trim($slug) !== '',
        )));

        if ($wanted === []) {
            return $this->latestBooks();
        }

        $books = Ebook::query()
            ->published()
            ->whereIn('slug', $wanted)
            ->withMax('pages as pages_max_number', 'number')
            ->get()
            ->keyBy('slug');

        $featured = collect($wanted)
            ->map(fn (string $slug): ?Ebook => $books->get($slug))
            ->filter(fn (?Ebook $ebook): bool => $ebook instanceof Ebook)
            ->take(3)
            ->values();

        return $featured->isNotEmpty() ? $featured : $this->latestBooks();
    }

    /**
     * @return Collection<int, Ebook>
     */
    private function latestBooks(): Collection
    {
        return Ebook::query()
            ->published()
            ->withMax('pages as pages_max_number', 'number')
            ->orderByDesc('published_at')
            ->orderBy('title')
            ->limit(3)
            ->get();
    }

    /**
     * @param  array{count: int, average: string|null}  $rating
     * @return array{slug: string, title: string, summary: string|null, cover_url: string|null, price_kz: int, page_count: int, url: string, rating: array{count: int, average: string|null}}
     */
    private function bookCard(Ebook $ebook, array $rating): array
    {
        return [
            'slug' => $ebook->slug,
            'title' => $ebook->title,
            'summary' => $this->summary($ebook->description),
            'cover_url' => $this->coverUrl($ebook),
            'price_kz' => $ebook->price_kz,
            'page_count' => $ebook->effectivePageCount(),
            'url' => route('biblioteca.show', $ebook),
            'rating' => $rating,
        ];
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
        if ($ebook->cover_path === null || trim($ebook->cover_path) === '') {
            return null;
        }

        return Storage::disk(Ebook::COVER_DISK)->url($ebook->cover_path);
    }
}
