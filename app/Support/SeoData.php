<?php

namespace App\Support;

use App\Models\Ebook;
use App\Models\Review;
use App\Models\SiteContent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

final class SeoData
{
    /**
     * @return array<string, mixed>
     */
    public static function forRequest(Request $request): array
    {
        $content = SiteContent::values();
        $siteName = (string) ($content['site.name'] ?? 'Laudi Maison');
        $title = (string) ($content['site.default_meta_title'] ?? $siteName);
        $description = (string) ($content['site.default_meta_description'] ?? '');
        $canonical = url()->current();
        $robots = 'noindex, nofollow';
        $type = 'website';
        $image = PublicSiteData::imageUrl($content['site.og_image_path'] ?? null);
        $jsonLd = [];

        $route = $request->route()?->getName();
        $ebook = $request->route('ebook');

        if ($route === 'home') {
            $robots = 'index, follow';
            $canonical = url('/');
            $organization = array_filter([
                '@context' => 'https://schema.org',
                '@type' => 'Organization',
                'name' => $siteName,
                'url' => url('/'),
                'logo' => PublicSiteData::imageUrl($content['site.logo_path'] ?? null),
            ], fn (mixed $value): bool => $value !== null);

            $jsonLd[] = $organization;
        } elseif ($route === 'biblioteca.index') {
            $robots = 'index, follow';
            $title = "Biblioteca — {$siteName}";
            $description = (string) ($content['site.catalog_meta_description'] ?? '');
            $canonical = route('biblioteca.index');
        } elseif ($route === 'legal.terms' || $route === 'legal.privacy') {
            // As páginas legais só passam a indexáveis depois da aprovação final.
            $robots = 'noindex, follow';
            $prefix = $route === 'legal.terms' ? 'legal.terms' : 'legal.privacy';
            $pageTitle = trim((string) ($content[$prefix.'.title'] ?? ''));
            $pageBody = trim((string) ($content[$prefix.'.body'] ?? ''));
            $title = $pageTitle !== '' ? "{$pageTitle} — {$siteName}" : $siteName;
            $plainBody = (string) preg_replace(
                ['/^##\s+/m', '/\*\*(.+?)\*\*/', '/\[([^\]]+)\]\([^)]+\)/'],
                ['', '$1', '$1'],
                strip_tags($pageBody),
            );
            $description = $pageBody !== ''
                ? Str::limit(Str::squish($plainBody), 160)
                : (string) ($content['site.default_meta_description'] ?? '');
            $canonical = route($route);
        } elseif ($route === 'biblioteca.show' && $ebook instanceof Ebook) {
            $robots = 'index, follow';
            $title = "{$ebook->title} — {$siteName}";
            $description = $ebook->description !== null && trim($ebook->description) !== ''
                ? Str::limit(Str::squish(strip_tags($ebook->description)), 160)
                // Fallback provisório enquanto o livro não tiver descrição editorial.
                : "Descobre {$ebook->title} na biblioteca da Laudi Maison.";
            $canonical = route('biblioteca.show', $ebook);
            $type = 'book';
            $image = self::coverUrl($ebook) ?? $image;

            $book = array_filter([
                '@context' => 'https://schema.org',
                '@type' => 'Book',
                'name' => $ebook->title,
                'description' => $description,
                'url' => $canonical,
                'image' => $image,
                'bookFormat' => 'https://schema.org/EBook',
                'inLanguage' => 'pt-PT',
                'publisher' => [
                    '@type' => 'Organization',
                    'name' => $siteName,
                ],
            ]);

            $visibleReviews = Review::query()
                ->where('ebook_id', $ebook->id)
                ->visible();
            $reviewCount = (clone $visibleReviews)->count();
            $reviewAverage = $reviewCount > 0
                ? (float) (clone $visibleReviews)->avg('rating')
                : null;

            if ($reviewCount > 0 && $reviewAverage !== null) {
                $book['aggregateRating'] = [
                    '@type' => 'AggregateRating',
                    'ratingValue' => round($reviewAverage, 1),
                    'reviewCount' => $reviewCount,
                    'bestRating' => 5,
                    'worstRating' => 1,
                ];

                $reviews = (clone $visibleReviews)
                    ->whereNotNull('comment')
                    ->with('user')
                    ->latest()
                    ->limit(10)
                    ->get()
                    ->map(fn (Review $review): array => [
                        '@type' => 'Review',
                        'author' => [
                            '@type' => 'Person',
                            'name' => self::publicName($review->user->name ?? 'Leitora'),
                        ],
                        'reviewRating' => [
                            '@type' => 'Rating',
                            'ratingValue' => $review->rating,
                            'bestRating' => 5,
                            'worstRating' => 1,
                        ],
                        'reviewBody' => $review->comment,
                        'datePublished' => $review->created_at?->toDateString(),
                    ])
                    ->all();

                if ($reviews !== []) {
                    $book['review'] = $reviews;
                }
            }

            $jsonLd[] = $book;
        }

        return [
            'title' => $title,
            'description' => $description,
            'canonical' => $canonical,
            'robots' => $robots,
            'type' => $type,
            'image' => $image,
            'site_name' => $siteName,
            'json_ld' => $jsonLd,
            'json_ld_html' => $jsonLd === [] ? null : self::jsonLdHtml($jsonLd),
        ];
    }

    /**
     * Serializa o JSON-LD para injecção em `<script type="application/ld+json">`.
     *
     * `JSON_HEX_TAG`/`JSON_HEX_AMP`/`JSON_HEX_APOS`/`JSON_HEX_QUOT` impedem que
     * um título ou descrição fechem a tag e injetem HTML. O consumidor usa este
     * valor já escapado, em vez de `JSON.stringify` no cliente.
     *
     * @param  array<int, array<string, mixed>>  $jsonLd
     */
    private static function jsonLdHtml(array $jsonLd): string
    {
        return json_encode(
            $jsonLd,
            JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
                | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
                | JSON_THROW_ON_ERROR,
        );
    }

    private static function publicName(string $name): string
    {
        $name = trim($name);

        return $name === '' ? 'Leitora' : explode(' ', $name)[0];
    }

    private static function coverUrl(Ebook $ebook): ?string
    {
        if ($ebook->cover_path === null || trim($ebook->cover_path) === '') {
            return null;
        }

        return Storage::disk(Ebook::COVER_DISK)->url($ebook->cover_path);
    }
}
