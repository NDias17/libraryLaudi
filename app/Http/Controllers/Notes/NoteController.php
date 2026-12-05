<?php

namespace App\Http\Controllers\Notes;

use App\Contracts\PurchasePolicy;
use App\Enums\EbookStatus;
use App\Http\Controllers\Controller;
use App\Models\Ebook;
use App\Models\Note;
use App\Models\User;
use App\Support\Notes\NotePalette;
use App\Support\Notes\NotePresenter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

final class NoteController extends Controller
{
    public function __construct(private readonly PurchasePolicy $purchases) {}

    /**
     * Lista «As minhas notas», agrupável por livro e filtrável por cor.
     *
     * A consulta parte sempre da relação do utilizador autenticado, pelo que
     * notas de outro leitor nunca entram na resposta. Admin e developer não
     * têm acesso: a policy exige o papel de leitor.
     */
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Note::class);

        $user = $this->reader($request);
        $data = $request->validate([
            'book' => ['nullable', 'string', 'max:255'],
            'color' => ['nullable', 'string', Rule::in(NotePalette::values())],
        ]);

        $book = isset($data['book']) && is_string($data['book'])
            ? $data['book']
            : null;
        $color = isset($data['color']) && is_string($data['color'])
            ? $data['color']
            : null;

        $notes = $user->notes()
            ->with('ebook')
            ->when(
                $book !== null,
                fn (Builder $query): Builder => $query->whereHas(
                    'ebook',
                    fn (Builder $ebookQuery): Builder => $ebookQuery->where('slug', $book),
                ),
            )
            ->when(
                $color !== null,
                fn (Builder $query): Builder => $query->whereIn(
                    'color',
                    NotePalette::storageValuesFor($color),
                ),
            )
            ->latest('created_at')
            ->latest('id')
            ->get()
            ->map(fn (Note $note): array => NotePresenter::toArray($note))
            ->values()
            ->all();

        return Inertia::render('Notes/Index', [
            'notes' => $notes,
            'books' => $this->booksWithNotes($user),
            'colors' => NotePalette::options(),
            'filters' => [
                'book' => $book,
                'color' => $color,
            ],
            'library_url' => route('biblioteca.index'),
            'dashboard_url' => route('dashboard'),
        ]);
    }

    /**
     * Cria uma nota de página inteira. As notas de selecção pertencem à #78 e
     * chegam por outro fluxo; aqui `selected_text` e `position` ficam nulos.
     */
    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', Note::class);

        $user = $this->reader($request);
        $data = $request->validate([
            'ebook_id' => [
                'required',
                'integer',
                Rule::exists('ebooks', 'id')->where(
                    fn ($query) => $query->where('status', EbookStatus::Publicado->value),
                ),
            ],
            'page' => ['required', 'integer', 'min:1'],
            'color' => ['required', 'string', Rule::in(NotePalette::values())],
            'body' => ['required', 'string', 'max:2000'],
        ]);

        $ebook = Ebook::query()->findOrFail((int) $data['ebook_id']);
        $page = (int) $data['page'];

        if (! $ebook->pages()->where('number', $page)->exists()) {
            throw ValidationException::withMessages([
                'page' => 'A página indicada não existe neste Ebook.',
            ]);
        }

        // A nota pertence à página tal como o leitor a vê: só é permitida em
        // páginas de degustação ou quando existe uma compra aprovada. Sem
        // isto, a API deixaria criar notas em páginas pagas.
        $isPreview = $page <= $ebook->preview_pages;
        $hasPurchase = $this->purchases->hasApprovedPurchase($user, $ebook);

        abort_unless($isPreview || $hasPurchase, 403);

        $user->notes()->create([
            'ebook_id' => $ebook->id,
            'page' => $page,
            'color' => $data['color'],
            'selected_text' => null,
            'position' => null,
            'body' => trim((string) $data['body']),
        ]);

        return back()->with('success', 'Nota guardada.');
    }

    /**
     * Actualiza cor e texto. O dono e o Ebook da nota nunca mudam por aqui.
     */
    public function update(Request $request, Note $note): RedirectResponse
    {
        Gate::authorize('update', $note);

        $data = $request->validate([
            'color' => ['sometimes', 'required', 'string', Rule::in(NotePalette::values())],
            'body' => ['sometimes', 'required', 'string', 'max:2000'],
        ]);

        if (isset($data['body']) && is_string($data['body'])) {
            $data['body'] = trim($data['body']);
        }

        $note->fill($data)->save();

        return back()->with('success', 'Nota actualizada.');
    }

    public function destroy(Note $note): RedirectResponse
    {
        Gate::authorize('delete', $note);

        $note->delete();

        return back()->with('success', 'Nota apagada.');
    }

    private function reader(Request $request): User
    {
        $user = $request->user();

        if (! $user instanceof User) {
            abort(403);
        }

        return $user;
    }

    /**
     * @return list<array{slug: string, title: string, count: int}>
     */
    private function booksWithNotes(User $user): array
    {
        return $user->notes()
            ->with('ebook')
            ->get()
            ->groupBy(fn (Note $note): int => $note->ebook_id)
            ->map(function (Collection $notes): array {
                /** @var Note $first */
                $first = $notes->first();
                /** @var Ebook $ebook */
                $ebook = $first->ebook;

                return [
                    'slug' => $ebook->slug,
                    'title' => $ebook->title,
                    'count' => $notes->count(),
                ];
            })
            ->sortBy('title')
            ->values()
            ->all();
    }
}
