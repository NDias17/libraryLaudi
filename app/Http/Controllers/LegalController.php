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
        return $this->render(
            $request,
            'Termos e condições',
            'Os termos e condições serão publicados depois da aprovação da Laura. Até lá, esta página serve apenas para manter a navegação funcional.',
        );
    }

    public function privacy(Request $request): Response
    {
        return $this->render(
            $request,
            'Privacidade',
            'A política de privacidade será publicada depois da aprovação da Laura. Até lá, esta página serve apenas para manter a navegação funcional.',
        );
    }

    private function render(Request $request, string $title, string $body): Response
    {
        $content = SiteContent::values();

        return Inertia::render('Legal/Show', [
            'site' => PublicSiteData::site($content),
            'content' => $content,
            'navigation' => PublicSiteData::navigation($request->user()),
            'provisional' => PublicSiteData::provisional(),
            'title' => $title,
            'body' => $body,
        ]);
    }
}
