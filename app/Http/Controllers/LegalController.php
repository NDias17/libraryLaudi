<?php

namespace App\Http\Controllers;

use App\Models\SiteContent;
use App\Support\PublicSiteData;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class LegalController extends Controller
{
    public function terms(Request $request): Response
    {
        return $this->render($request, 'terms');
    }

    public function privacy(Request $request): Response
    {
        return $this->render($request, 'privacy');
    }

    private function render(Request $request, string $page): Response
    {
        $content = SiteContent::values();
        $prefix = "legal.{$page}";
        $published = (bool) ($content["{$prefix}.published"] ?? false);
        $fallbackTitle = $page === 'terms' ? 'Termos e condições' : 'Política de privacidade';
        $fallbackBody = $page === 'terms'
            ? 'Os termos e condições estão em preparação. Contacta a Laudi Maison através dos canais oficiais enquanto esta página não estiver publicada.'
            : 'A política de privacidade está em preparação. Contacta a Laudi Maison através dos canais oficiais enquanto esta página não estiver publicada.';

        $body = trim((string) ($content["{$prefix}.body"] ?? ''));

        return Inertia::render('Legal/Show', [
            'site' => PublicSiteData::site($content),
            'content' => $content,
            'navigation' => PublicSiteData::navigation($request->user()),
            'provisional' => ! $published || PublicSiteData::provisional(),
            'published' => $published,
            'title' => (string) ($content["{$prefix}.title"] ?? $fallbackTitle),
            'body' => $body !== '' ? $body : $fallbackBody,
        ]);
    }
}
