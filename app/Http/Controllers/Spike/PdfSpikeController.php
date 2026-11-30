<?php

namespace App\Http\Controllers\Spike;

use App\Http\Controllers\Controller;
use App\Models\Ebook;
use Inertia\Inertia;
use Inertia\Response;

final class PdfSpikeController extends Controller
{
    /**
     * Apresenta o protótipo PDF.js para uma página existente de um Ebook.
     *
     * O conteúdo continua a ser servido pela rota `leitor.pagina`, que aplica
     * publicação, degustação, compra, cache e throttling. Esta rota apenas
     * disponibiliza o ecrã de teste em local/testing.
     */
    public function show(Ebook $ebook, int $page): Response
    {
        abort_unless($ebook->isPublished(), 404);
        abort_unless($ebook->pages()->where('number', $page)->exists(), 404);

        return Inertia::render('Spike/PdfTest', [
            'ebook' => $ebook->slug,
            'page' => $page,
            'pageUrl' => route('leitor.pagina', [$ebook, $page]),
        ]);
    }
}
