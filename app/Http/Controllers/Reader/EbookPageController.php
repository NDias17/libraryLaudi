<?php

namespace App\Http\Controllers\Reader;

use App\Contracts\PurchasePolicy;
use App\Http\Controllers\Controller;
use App\Models\Ebook;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class EbookPageController extends Controller
{
    public function __construct(private readonly PurchasePolicy $purchases) {}

    /**
     * Serve uma página a partir do disco privado, depois de validar o acesso.
     */
    public function show(Ebook $ebook, int $number): StreamedResponse
    {
        abort_if($number < 1, 404);
        abort_unless($ebook->isPublished(), 404);

        // A relação está limitada ao Ebook, pelo que páginas de outra obra
        // e números inexistentes dão 404.
        $page = $ebook->pages()->where('number', $number)->firstOrFail();

        $user = auth()->user();
        $isPreview = $number <= $ebook->preview_pages;
        $hasPurchase = $user !== null && $this->purchases->hasApprovedPurchase($user, $ebook);

        abort_unless($isPreview || $hasPurchase, 403);

        $disk = Storage::disk(Ebook::CONTENT_DISK);
        abort_unless($disk->exists($page->file_path), 404);

        $response = $disk->response($page->file_path);
        $response->headers->set('Cache-Control', 'private, no-store');
        $response->headers->set('X-Content-Type-Options', 'nosniff');

        return $response;
    }
}
