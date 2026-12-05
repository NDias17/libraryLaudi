<?php

namespace App\Http\Controllers\Reader;

use App\Contracts\PurchasePolicy;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Ebook;
use App\Models\Note;
use App\Models\User;
use App\Support\Notes\NotePresenter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Notas de selecção do leitor.
 *
 * A rota está sempre limitada ao Ebook e a nota é procurada dentro desse
 * Ebook. Assim, um id de outro livro não serve para alterar ou apagar nada.
 */
final class NoteController extends Controller
{
    /**
     * Lista explícita da UI da M4. `NoteColor` ainda tem `clay` no modelo
     * (#77); a limpeza está na #90.
     *
     * @var list<string>
     */
    private const UI_COLORS = ['ivory', 'sand', 'cocoa', 'espresso'];

    public function __construct(private readonly PurchasePolicy $purchases) {}

    public function store(Request $request, Ebook $ebook): JsonResponse
    {
        abort_unless($ebook->isPublished(), 404);

        Gate::authorize('create', Note::class);

        $user = $request->user();

        if (! $user instanceof User || $user->role !== UserRole::Leitor) {
            abort(403);
        }

        $data = $request->validate([
            'page' => ['required', 'integer', 'min:1'],
            'color' => ['required', 'string', Rule::in(self::UI_COLORS)],
            'selected_text' => ['required', 'string', 'max:5000'],
            'position' => ['required', 'array', 'min:1', 'max:80'],
            'position.*.x' => ['required', 'numeric', 'between:0,1'],
            'position.*.y' => ['required', 'numeric', 'between:0,1'],
            'position.*.width' => ['required', 'numeric', 'gt:0', 'max:1'],
            'position.*.height' => ['required', 'numeric', 'gt:0', 'max:1'],
            'body' => ['nullable', 'string', 'max:5000'],
        ], [
            'position.required' => 'Selecciona um trecho antes de guardar a nota.',
            'position.min' => 'Selecciona um trecho antes de guardar a nota.',
            'selected_text.required' => 'Selecciona um trecho antes de guardar a nota.',
            'color.in' => 'Escolhe uma das quatro cores disponíveis.',
        ]);

        $page = (int) $data['page'];

        if (! $ebook->pages()->where('number', $page)->exists()) {
            throw ValidationException::withMessages([
                'page' => 'A página indicada não existe neste Ebook.',
            ]);
        }

        $isPreview = $page <= $ebook->preview_pages;
        $hasPurchase = $this->purchases->hasApprovedPurchase($user, $ebook);

        abort_unless($isPreview || $hasPurchase, 403);

        $selectedText = trim((string) $data['selected_text']);

        if ($selectedText === '') {
            throw ValidationException::withMessages([
                'selected_text' => 'Selecciona um trecho antes de guardar a nota.',
            ]);
        }

        /** @var array<int, array{x: float, y: float, width: float, height: float}> $position */
        $position = array_map(
            fn (array $rect): array => [
                'x' => (float) $rect['x'],
                'y' => (float) $rect['y'],
                'width' => (float) $rect['width'],
                'height' => (float) $rect['height'],
            ],
            array_values($data['position']),
        );

        foreach ($position as $rect) {
            if (
                $rect['x'] + $rect['width'] > 1.000001
                || $rect['y'] + $rect['height'] > 1.000001
            ) {
                throw ValidationException::withMessages([
                    'position' => 'Cada rectângulo da selecção tem de caber dentro da página.',
                ]);
            }
        }

        $note = $ebook->notes()->create([
            'user_id' => $user->id,
            'page' => $page,
            'color' => (string) $data['color'],
            'selected_text' => $selectedText,
            'position' => $position,
            'body' => $this->normalizeBody($data['body'] ?? null),
        ]);

        return response()->json([
            'note' => $this->payload($note),
        ], 201);
    }

    public function update(Request $request, Ebook $ebook, Note $note): JsonResponse
    {
        $this->ensureNoteBelongsToEbook($ebook, $note);

        Gate::authorize('update', $note);

        $data = $request->validate([
            'color' => ['sometimes', 'required', 'string', Rule::in(self::UI_COLORS)],
            'body' => ['sometimes', 'nullable', 'string', 'max:5000'],
        ], [
            'color.in' => 'Escolhe uma das quatro cores disponíveis.',
        ]);

        if (array_key_exists('body', $data)) {
            $data['body'] = $this->normalizeBody($data['body']);
        }

        $note->fill($data)->save();
        $note->refresh();

        return response()->json([
            'note' => $this->payload($note),
        ]);
    }

    public function destroy(Ebook $ebook, Note $note): Response
    {
        $this->ensureNoteBelongsToEbook($ebook, $note);

        Gate::authorize('delete', $note);

        $note->delete();

        return response()->noContent();
    }

    private function ensureNoteBelongsToEbook(Ebook $ebook, Note $note): void
    {
        abort_unless($note->ebook_id === $ebook->id, 404);
    }

    private function normalizeBody(mixed $body): ?string
    {
        if (! is_string($body)) {
            return null;
        }

        $body = trim($body);

        return $body === '' ? null : $body;
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(Note $note): array
    {
        $note->loadMissing('ebook');

        return NotePresenter::toArray($note);
    }
}
