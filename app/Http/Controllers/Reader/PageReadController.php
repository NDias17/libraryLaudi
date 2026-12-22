<?php

namespace App\Http\Controllers\Reader;

use App\Contracts\PurchasePolicy;
use App\Http\Controllers\Controller;
use App\Models\Ebook;
use App\Models\PageRead;
use App\Models\User;
use App\Services\Reading\PageReadRecorder;
use App\Services\Reading\ReadingSession;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

final class PageReadController extends Controller
{
    public function __construct(
        private readonly PurchasePolicy $purchases,
        private readonly PageReadRecorder $recorder,
        private readonly ReadingSession $sessions,
    ) {}

    /**
     * Marca uma página como lida e devolve o estado do ritmo.
     *
     * A página tem de existir e estar dentro do acesso do leitor. Um pedido
     * repetido ou demasiado próximo é ignorado sem erro visível.
     */
    public function visible(Request $request, Ebook $ebook, int $number): Response
    {
        $user = $this->authorizePage($request, $ebook, $number);

        $this->sessions->markVisible($user, $ebook, $number);

        return response()->noContent();
    }

    public function store(Request $request, Ebook $ebook, int $number): JsonResponse
    {
        $user = $this->authorizePage($request, $ebook, $number);

        return response()->json(
            $this->recorder->record(
                $user,
                $ebook,
                $number,
                PageRead::dayFor(now()),
            ),
        );
    }

    private function authorizePage(Request $request, Ebook $ebook, int $number): User
    {
        abort_unless($ebook->isPublished(), 404);

        Gate::authorize('create', PageRead::class);

        $user = $request->user();

        if (! $user instanceof User) {
            abort(403);
        }

        abort_if($ebook->pages()->where('number', $number)->doesntExist(), 404);

        $totalPages = $ebook->effectivePageCount();
        $hasPurchase = $this->purchases->hasApprovedPurchase($user, $ebook);
        $maxAccessiblePage = min(
            $hasPurchase ? $totalPages : $ebook->preview_pages,
            $totalPages,
        );

        abort_if($number > $maxAccessiblePage, 403);

        return $user;
    }
}
