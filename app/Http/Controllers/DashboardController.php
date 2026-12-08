<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\User;
use App\Services\Reading\ContinueReadingPresenter;
use App\Services\Reading\RhythmPresenter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class DashboardController extends Controller
{
    /**
     * Reúne o resumo d'A minha conta. Cada bloco é preparado à parte: se uma
     * contagem falhar, o bloco fica indisponível e a página continua a abrir,
     * em vez de bloquear os restantes.
     */
    public function __invoke(
        Request $request,
        RhythmPresenter $rhythm,
        ContinueReadingPresenter $continueReading,
    ): Response {
        $user = $request->user();

        if (! $user instanceof User) {
            abort(403);
        }

        $isReader = $user->role === UserRole::Leitor;

        return Inertia::render('Dashboard', [
            'rhythm' => $isReader
                ? rescue(fn (): array => $rhythm->present($user), null, true)
                : null,
            'library' => $isReader
                ? rescue(fn (): array => [
                    'favorites_count' => $user->favorites()
                        ->whereHas('ebook', fn (Builder $query) => $query->published())
                        ->count(),
                    'continue_reading' => $continueReading->present($user),
                ], null, true)
                : null,
            'notes_count' => $isReader
                ? rescue(fn (): int => $user->notes()->count(), null, true)
                : null,
            'urls' => [
                'library' => route('library.index'),
                'catalog' => route('biblioteca.index'),
                'notes' => route('notes.index'),
                'medals' => route('library.medals'),
                'profile' => route('profile.edit'),
                'panel' => url('/painel'),
            ],
        ]);
    }
}
