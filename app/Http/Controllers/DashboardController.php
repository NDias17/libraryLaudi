<?php

namespace App\Http\Controllers;

use App\Enums\EbookStatus;
use App\Enums\UserRole;
use App\Models\Ebook;
use App\Models\ReadingProgress;
use App\Models\User;
use App\Services\Reading\RhythmPresenter;
use Illuminate\Database\Eloquent\Builder;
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
                    ? $user->favorites()
                        ->whereHas('ebook', fn (Builder $query) => $query->where('status', EbookStatus::Publicado->value))
                        ->count()
                    : 0,
                'notes_count' => $isReader ? $user->notes()->count() : 0,
                'medals_earned' => $state['earned_count'] ?? 0,
                'medals_total' => $state['total_medals'] ?? 0,
                'coupons_count' => $isReader ? $this->availableCoupons($user) : 0,
                'continue' => $isReader ? $this->continueReading($user) : null,
                'urls' => [
                    'catalog' => route('biblioteca.index'),
                    'library' => route('library.index'),
                    'notes' => route('notes.index'),
                    'medals' => route('library.medals'),
                    'coupons' => route('coupons.index'),
                    'profile' => route('profile.edit'),
                    'panel' => route('filament.admin.pages.dashboard'),
                ],
            ],
        ]);
    }

    /**
     * Cupões disponíveis que o leitor ainda pode aplicar.
     */
    private function availableCoupons(User $user): int
    {
        $owned = $user->purchases()->approved()->pluck('ebook_id')->all();

        return $user->coupons()
            ->whereNull('status')
            ->where('valid_from', '<=', now())
            ->where('valid_until', '>', now())
            ->whereNotIn('ebook_id', $owned)
            ->count();
    }

    /**
     * @return array{title: string, page: int, total: int, url: string}|null
     */
    private function continueReading(User $user): ?array
    {
        $progressTable = (new ReadingProgress)->getTable();

        $progress = $user->readingProgresses()
            ->join('ebooks', 'ebooks.id', '=', $progressTable.'.ebook_id')
            ->where('ebooks.status', EbookStatus::Publicado->value)
            ->whereNull($progressTable.'.completed_at')
            ->whereColumn($progressTable.'.last_page', '<=', 'ebooks.page_count')
            ->orderByDesc($progressTable.'.updated_at')
            ->orderByDesc($progressTable.'.id')
            ->select($progressTable.'.*')
            ->with('ebook')
            ->first();

        $ebook = $progress?->ebook;

        if (! $progress instanceof ReadingProgress || ! $ebook instanceof Ebook) {
            return null;
        }

        return [
            'title' => $ebook->title,
            'page' => $progress->last_page,
            'total' => $ebook->page_count,
            'url' => route('leitor.show', [$ebook, $progress->last_page]),
        ];
    }
}
