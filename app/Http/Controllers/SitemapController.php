<?php

namespace App\Http\Controllers;

use App\Models\Ebook;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\URL;

final class SitemapController extends Controller
{
    public function index(): Response
    {
        $urls = [
            ['loc' => url('/'), 'lastmod' => null],
            ['loc' => route('biblioteca.index'), 'lastmod' => null],
        ];

        Ebook::query()
            ->published()
            ->orderBy('slug')
            ->get(['slug', 'updated_at'])
            ->each(function (Ebook $ebook) use (&$urls): void {
                $urls[] = [
                    'loc' => route('biblioteca.show', $ebook),
                    'lastmod' => $ebook->updated_at?->toAtomString(),
                ];
            });

        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n";
        $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n";

        foreach ($urls as $url) {
            $xml .= "  <url>\n";
            $xml .= '    <loc>'.htmlspecialchars($url['loc'], ENT_XML1)."</loc>\n";

            if ($url['lastmod'] !== null) {
                $xml .= '    <lastmod>'.$url['lastmod']."</lastmod>\n";
            }

            $xml .= "  </url>\n";
        }

        $xml .= '</urlset>'."\n";

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    public function robots(): Response
    {
        $lines = [
            'User-agent: *',
            'Allow: /',
            'Disallow: /painel',
            'Disallow: /dashboard',
            'Disallow: /minha-biblioteca',
            'Disallow: /biblioteca/medalhas',
            'Disallow: /notas',
            'Disallow: /compras',
            'Disallow: /leitor',
            'Disallow: /profile',
            'Disallow: /login',
            'Disallow: /register',
            'Disallow: /verify-email',
            'Disallow: /confirm-password',
            'Disallow: /forgot-password',
            'Disallow: /reset-password',
            'Disallow: /password',
            '',
            'Sitemap: '.URL::to('/sitemap.xml'),
        ];

        return response(implode("\n", $lines)."\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }
}
