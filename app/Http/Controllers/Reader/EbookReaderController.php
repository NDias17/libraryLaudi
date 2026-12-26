<?php

namespace App\Http\Controllers\Reader;

use App\Contracts\PurchasePolicy;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Ebook;
use App\Models\Note;
use App\Models\ReadingProgress;
use App\Models\User;
use App\Services\Reading\ReadingRules;
use App\Services\Reading\RhythmPresenter;
use App\Support\Notes\NotePresenter;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class EbookReaderController extends Controller
{
    public function __construct(
        private readonly PurchasePolicy $purchases,
        private readonly RhythmPresenter $rhythm,
        private readonly ReadingRules $rules,
    ) {}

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
        abort_unless($ebook->isPublished(), 404);

        $user = $request->user();

        $progress = $user instanceof User
            ? ReadingProgress::query()
                ->where('user_id', $user->id)
                ->where('ebook_id', $ebook->id)
                ->first()
            : null;

        if ($number === null) {
            $number = $progress instanceof ReadingProgress && ! $progress->isCompleted()
                ? $progress->last_page
                : 1;
        }

        abort_if($number < 1, 404);

        $page = $ebook->pages()->where('number', $number)->first();

        // Se o PDF foi reprocessado e a página guardada já não existe,
        // recomeça na primeira página em vez de deixar o leitor bloqueado.
        if (
            $page === null
            && $progress instanceof ReadingProgress
            && $progress->last_page === $number
        ) {
            $number = 1;
            $page = $ebook->pages()->where('number', $number)->first();
        }

        abort_if($page === null, 404);

        $hasPurchase = $user !== null
            && $this->purchases->hasApprovedPurchase($user, $ebook);

        $pageModels = $ebook->pages()
            ->get(['number', 'width', 'height', 'rotation']);

        $available = (int) ($pageModels->max('number') ?? 0);
        $totalPages = $available > 0 ? $available : $ebook->page_count;
        $maxAccessiblePage = min(
            $hasPurchase ? $totalPages : $ebook->preview_pages,
            $totalPages,
        );
        $canRead = $number <= $maxAccessiblePage;

        $pages = $pageModels
            ->map(fn ($ebookPage): array => [
                'number' => $ebookPage->number,
                'width' => $ebookPage->width,
                'height' => $ebookPage->height,
                'rotation' => $ebookPage->rotation,
            ])
            ->all();

        $notes = $user instanceof User && $user->role === UserRole::Leitor
            ? $user->notes()
                ->with('ebook')
                ->where('ebook_id', $ebook->id)
                ->where('page', '<=', $maxAccessiblePage)
                ->latest('created_at')
                ->latest('id')
                ->get()
                ->map(fn (Note $note): array => NotePresenter::toArray($note))
                ->values()
                ->all()
            : [];

        return Inertia::render('Reader/Show', [
            'ebook' => [
                'id' => $ebook->id,
                'slug' => $ebook->slug,
                'title' => $ebook->title,
                'pageCount' => $totalPages,
                'previewPages' => $ebook->preview_pages,
            ],
            'pages' => $pages,
            'notes' => $notes,
            'notesUrl' => route('notes.index'),
            'noteStoreUrl' => route('notes.store'),
            'initialPage' => $number,
            'canRead' => $canRead,
            'maxAccessiblePage' => $maxAccessiblePage,
            'pageUrl' => $canRead
                ? route('leitor.pagina', [$ebook, $number])
                : null,
            'pageUrlTemplate' => route('leitor.pagina', [$ebook, '__page__']),
            'readerUrlTemplate' => route('leitor.show', [$ebook, '__page__']),
            'progressUrl' => route('leitor.progresso', $ebook),
            'pageVisibleUrlTemplate' => route('leitor.paginas.visivel', [$ebook, '__page__']),
            'pageReadUrlTemplate' => route('leitor.paginas.lida', [$ebook, '__page__']),
            'rhythm' => $user instanceof User && $user->role === UserRole::Leitor
                ? $this->rhythm->present($user)
                : null,
            'secondsPerPage' => $this->rules->secondsPerPage(),
            'medalsUrl' => route('library.medals'),
        ]);
    }
}
