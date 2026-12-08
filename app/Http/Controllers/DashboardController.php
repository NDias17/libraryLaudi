<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\Ebook;
use App\Models\User;
use App\Services\Reading\RhythmPresenter;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class DashboardController extends Controller
{
    public function __invoke(Request $request, RhythmPresenter $rhythm): Response
    {
        $user = $request->user();

        if (! $user instanceof User) {
            abort(403);
        }

        $isReader = $user->role === UserRole::Leitor;
        $state = $isReader ? $rhythm->present($user) : null;

        return Inertia::render('Dashboard', [
            'rhythm' => $state,
            'medals_url' => route('library.medals'),
            'dashboard' => [
                'library_count' => $isReader
                    ? $user->purchases()->approved()->distinct('ebook_id')->count('ebook_id')
                    : 0,
                'notes_count' => $isReader ? $user->notes()->count() : 0,
                'medals_earned' => $state['earned_count'] ?? 0,
                'medals_total' => $state['total_medals'] ?? 0,
                'continue' => $isReader ? $this->continueReading($user) : null,
                'urls' => [
                    'catalog' => route('biblioteca.index'),
                    'library' => route('library.index'),
                    'notes' => route('notes.index'),
                    'medals' => route('library.medals'),
                    'profile' => route('profile.edit'),
                    'panel' => route('filament.admin.pages.dashboard'),
                ],
            ],
        ]);
    }

    /**
     * @return array{title: string, page: int, total: int, url: string}|null
     */
    private function continueReading(User $user): ?array
    {
        $progress = $user->readingProgresses()->with('ebook')->get();

        foreach ($progress as $item) {
            $ebook = $item->ebook;

            if (! $ebook instanceof Ebook) {
                continue;
            }

            if ($item->isCompleted() || $item->last_page > $ebook->page_count) {
                continue;
            }

            return [
                'title' => $ebook->title,
                'page' => $item->last_page,
                'total' => $ebook->page_count,
                'url' => route('leitor.show', [$ebook, $item->last_page]),
            ];
        }

        return null;
    }
}
