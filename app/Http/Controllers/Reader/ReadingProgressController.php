<?php

namespace App\Http\Controllers\Reader;

use App\Contracts\PurchasePolicy;
use App\Http\Controllers\Controller;
use App\Models\Ebook;
use App\Models\ReadingProgress;
use App\Models\User;
use App\Services\Reading\ReadingProgressPresenter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

final class ReadingProgressController extends Controller
{
    public function __construct(
        private readonly PurchasePolicy $purchases,
        private readonly ReadingProgressPresenter $presenter,
    ) {}

    /**
     * Guarda a página actual do leitor autenticado.
     *
     * O cliente faz debounce; o servidor limita a frequência e recusa páginas
     * fora do direito de acesso (degustação ou compra aprovada).
     */
    public function store(Request $request, Ebook $ebook): JsonResponse
    {
        abort_unless($ebook->isPublished(), 404);

        Gate::authorize('create', ReadingProgress::class);

        $user = $request->user();

        if (! $user instanceof User) {
            abort(403);
        }

        $validated = $request->validate([
            'page' => ['required', 'integer', 'min:1'],
        ]);

        $page = $validated['page'];
        $totalPages = $ebook->effectivePageCount();
        $pageExists = $ebook->pages()->where('number', $page)->exists();
        $hasPurchase = $this->purchases->hasApprovedPurchase($user, $ebook);
        $maxAccessiblePage = min(
            $hasPurchase ? $totalPages : $ebook->preview_pages,
            $totalPages,
        );

        if (! $pageExists) {
            throw ValidationException::withMessages([
                'page' => 'Página não existe neste Ebook.',
            ]);
        }

        if ($page > $maxAccessiblePage) {
            throw ValidationException::withMessages([
                'page' => 'Página fora do acesso permitido.',
            ]);
        }

        $progress = ReadingProgress::query()->firstOrNew([
            'user_id' => $user->id,
            'ebook_id' => $ebook->id,
        ]);

        if ($progress->exists) {
            Gate::authorize('update', $progress);
        }

        $progress->last_page = $page;
        $progress->completed_at = $page >= $totalPages ? now() : null;

        $progress->save();

        return response()->json(
            $this->presenter->present($progress, $ebook, $totalPages),
        );
    }
}
