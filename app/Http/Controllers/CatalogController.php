<?php

namespace App\Http\Controllers;

use App\Models\Ebook;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

final class CatalogController extends Controller
{
    /**
     * Apresenta a biblioteca pública com os Ebooks publicados.
     *
     * Só são enviados os campos que o cartão precisa. Os caminhos privados
     * (`original_path`, páginas) e os detalhes de processamento ficam no
     * servidor.
     */
    public function index(): Response
    {
        $ebooks = Ebook::query()
            ->published()
            ->orderByDesc('published_at')
            ->orderBy('title')
            ->paginate(12)
            ->through(fn (Ebook $ebook): array => [
                'slug' => $ebook->slug,
                'title' => $ebook->title,
                'summary' => $this->summary($ebook->description),
                'cover_url' => $this->coverUrl($ebook),
                'price_kz' => $ebook->price_kz,
                'page_count' => $ebook->page_count,
                // A página de detalhe é entregue pela #56; centralizar o URL
                // aqui evita repetir o caminho em cada cartão.
                'url' => url('/biblioteca/'.$ebook->slug),
            ]);

        return Inertia::render('Catalog/Index', [
            'ebooks' => $ebooks,
        ]);
    }

    /**
     * Apresenta a página pública de um Ebook publicado.
     *
     * Um Ebook não publicado responde 404, tal como um slug inexistente.
     * O caminho do original e os detalhes de processamento nunca saem daqui.
     */
    public function show(Ebook $ebook): Response
    {
        abort_unless($ebook->isPublished(), 404);

        return Inertia::render('Catalog/Show', [
            'ebook' => [
                'slug' => $ebook->slug,
                'title' => $ebook->title,
                'description' => $ebook->description,
                'cover_url' => $this->coverUrl($ebook),
                'price_kz' => $ebook->price_kz,
                'page_count' => $ebook->page_count,
                'preview_pages' => $ebook->preview_pages,
                'sample_url' => route('leitor.show', [$ebook, 1]),
            ],
            'library_url' => route('biblioteca.index'),
        ]);
    }

    private function summary(?string $description): ?string
    {
        if ($description === null || trim($description) === '') {
            return null;
        }

        return Str::limit(Str::squish(strip_tags($description)), 160);
    }

    private function coverUrl(Ebook $ebook): ?string
    {
        $path = $ebook->cover_path;

        if ($path === null || trim($path) === '') {
            return null;
        }

        return Storage::disk(Ebook::COVER_DISK)->url($path);
    }
}
