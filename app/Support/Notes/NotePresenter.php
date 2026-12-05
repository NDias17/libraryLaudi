<?php

namespace App\Support\Notes;

use App\Models\Ebook;
use App\Models\Note;

/**
 * Serializa uma nota privada para as páginas de notas e para o leitor.
 *
 * O `user_id` e os caminhos internos não saem daqui. A posição normalizada
 * acompanha a nota porque o leitor da #78 a usa para desenhar o realce; a
 * lista da #79 mostra o texto seleccionado, se existir, e a página.
 */
final class NotePresenter
{
    /**
     * @return array{
     *     id: int,
     *     page: int,
     *     color: string,
     *     color_label: string,
     *     selected_text: string|null,
     *     position: array<int, array{x: float, y: float, width: float, height: float}>|null,
     *     body: string|null,
     *     created_at: string|null,
     *     updated_at: string|null,
     *     ebook: array{slug: string, title: string},
     *     reader_url: string,
     *     update_url: string,
     *     delete_url: string
     * }
     */
    public static function toArray(Note $note): array
    {
        /** @var Ebook $ebook */
        $ebook = $note->ebook;
        $color = NotePalette::normalize($note->color);

        return [
            'id' => $note->id,
            'page' => $note->page,
            'color' => $color->value,
            'color_label' => $color->label(),
            'selected_text' => $note->selected_text,
            'position' => $note->position,
            'body' => $note->body,
            'created_at' => $note->created_at?->toIso8601String(),
            'updated_at' => $note->updated_at?->toIso8601String(),
            'ebook' => [
                'slug' => $ebook->slug,
                'title' => $ebook->title,
            ],
            'reader_url' => route('leitor.show', [$ebook, $note->page]),
            'update_url' => route('notes.update', $note),
            'delete_url' => route('notes.destroy', $note),
        ];
    }
}
