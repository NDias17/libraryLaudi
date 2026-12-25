<?php

namespace App\Support\Notes;

use App\Enums\NoteColor;

/**
 * Paleta editorial de notas apresentada na interface da leitora.
 *
 * O enum e a UI usam apenas as quatro cores oficiais.
 */
final class NotePalette
{
    /**
     * @return list<NoteColor>
     */
    public static function colors(): array
    {
        return [
            NoteColor::Ivory,
            NoteColor::Sand,
            NoteColor::Cocoa,
            NoteColor::Espresso,
        ];
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(
            fn (NoteColor $color): string => $color->value,
            self::colors(),
        );
    }

    /**
     * @return list<array{value: string, label: string, hex: string}>
     */
    public static function options(): array
    {
        return array_map(
            fn (NoteColor $color): array => [
                'value' => $color->value,
                'label' => $color->label(),
                'hex' => $color->hex(),
            ],
            self::colors(),
        );
    }
}
