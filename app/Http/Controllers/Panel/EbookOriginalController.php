<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\Ebook;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class EbookOriginalController extends Controller
{
    /**
     * Mostra o PDF original a quem já entra no painel, sem expor o caminho
     * privado no formulário nem servir o ficheiro a leitoras.
     */
    public function show(Ebook $ebook): StreamedResponse
    {
        $user = auth()->user();

        abort_unless($user instanceof User && $user->role->canAccessPanel(), 403);

        $disk = Storage::disk(Ebook::CONTENT_DISK);

        abort_unless(
            filled($ebook->original_path) && $disk->exists($ebook->original_path),
            404,
        );

        $filename = preg_replace('/[^a-z0-9-]+/', '-', $ebook->slug) ?: 'ebook';
        $response = $disk->response($ebook->original_path, "{$filename}.pdf");

        $response->headers->set('Content-Type', 'application/pdf');
        $response->headers->set(
            'Content-Disposition',
            "inline; filename=\"{$filename}.pdf\"",
        );
        $response->headers->set('Cache-Control', 'private, no-store');
        $response->headers->set('X-Content-Type-Options', 'nosniff');

        return $response;
    }
}
