<?php

namespace App\Support;

use App\Models\Ebook;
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
            $jsonLd[] = [
                '@context' => 'https://schema.org',
                '@type' => 'Organization',
                'name' => $siteName,
                'url' => url('/'),
                'logo' => PublicSiteData::imageUrl($content['site.logo_path'] ?? null),
            ];
        } elseif ($route === 'biblioteca.index') {
            $robots = 'index, follow';
            $title = "Biblioteca — {$siteName}";
            $description = 'Catálogo de Ebooks da Laudi Maison para ler no telemóvel.';
            $canonical = route('biblioteca.index');
        } elseif ($route === 'biblioteca.show' && $ebook instanceof Ebook) {
            $robots = 'index, follow';
            $title = "{$ebook->title} — {$siteName}";
            $description = $ebook->description !== null && trim($ebook->description) !== ''
                ? Str::limit(Str::squish(strip_tags($ebook->description)), 160)
                : "Descobre {$ebook->title} na biblioteca da Laudi Maison.";
            $canonical = route('biblioteca.show', $ebook);
            $type = 'book';
            $image = self::coverUrl($ebook) ?? $image;

            $jsonLd[] = array_filter([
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
        } elseif ($route === 'legal.terms' || $route === 'legal.privacy') {
            $robots = 'noindex, follow';
            $title = $route === 'legal.terms'
                ? "Termos e condições — {$siteName}"
                : "Privacidade — {$siteName}";
            $canonical = url()->current();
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
        ];
    }

    private static function coverUrl(Ebook $ebook): ?string
    {
        if ($ebook->cover_path === null || trim($ebook->cover_path) === '') {
            return null;
        }

        return Storage::disk(Ebook::COVER_DISK)->url($ebook->cover_path);
    }
}
