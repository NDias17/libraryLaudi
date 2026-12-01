<?php

namespace App\Http\Controllers\Reader;

use App\Contracts\PurchasePolicy;
use App\Http\Controllers\Controller;
use App\Models\Ebook;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class EbookReaderController extends Controller
{
    public function __construct(private readonly PurchasePolicy $purchases) {}

    /**
     * Apresenta o leitor numa página concreta.
     *
     * O conteúdo continua a ser servido por `leitor.pagina` (#26), que decide
     * o acesso a cada pedido. Este controller só prepara os metadados e o
     * estado inicial; nunca envia caminhos de ficheiros nem páginas fora do
     * direito de acesso.
     */
    public function show(Request $request, Ebook $ebook, ?int $number = null): Response
    {
        $number ??= 1;

        abort_unless($ebook->isPublished(), 404);
        abort_if($number < 1, 404);

        $page = $ebook->pages()->where('number', $number)->first();

        abort_if($page === null, 404);

        $user = $request->user();
        $hasPurchase = $user !== null
            && $this->purchases->hasApprovedPurchase($user, $ebook);

        $lastAvailablePage = (int) ($ebook->pages()->max('number') ?? 0);
        $totalPages = max($ebook->page_count, $lastAvailablePage);
        $maxAccessiblePage = min(
            $hasPurchase ? $totalPages : $ebook->preview_pages,
            $totalPages,
        );
        $canRead = $number <= $maxAccessiblePage;

        $pages = $ebook->pages()
            ->get(['number', 'width', 'height', 'rotation'])
            ->map(fn ($ebookPage): array => [
                'number' => $ebookPage->number,
                'width' => $ebookPage->width,
                'height' => $ebookPage->height,
                'rotation' => $ebookPage->rotation,
            ])
            ->all();

        return Inertia::render('Reader/Show', [
            'ebook' => [
                'slug' => $ebook->slug,
                'title' => $ebook->title,
                'pageCount' => $totalPages,
                'previewPages' => $ebook->preview_pages,
            ],
            'pages' => $pages,
            'initialPage' => $number,
            'canRead' => $canRead,
            'maxAccessiblePage' => $maxAccessiblePage,
            'pageUrl' => $canRead
                ? route('leitor.pagina', [$ebook, $number])
                : null,
            'pageUrlTemplate' => route('leitor.pagina', [$ebook, '__page__']),
            'readerUrlTemplate' => route('leitor.show', [$ebook, '__page__']),
        ]);
    }
}
