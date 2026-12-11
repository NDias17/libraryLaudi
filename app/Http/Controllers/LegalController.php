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
        return $this->render($request, 'legal.terms');
    }

    public function privacy(Request $request): Response
    {
        return $this->render($request, 'legal.privacy');
    }

    private function render(Request $request, string $prefix): Response
    {
        $content = SiteContent::values();

        return Inertia::render('Legal/Show', [
            'site' => PublicSiteData::site($content),
            'content' => $content,
            'navigation' => PublicSiteData::navigation($request->user()),
            'provisional' => PublicSiteData::provisional(),
            'title' => (string) ($content[$prefix.'.title'] ?? ''),
            'body' => (string) ($content[$prefix.'.body'] ?? ''),
        ]);
    }
}
