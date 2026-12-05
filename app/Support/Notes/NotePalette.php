<?php

namespace App\Support\Notes;

use App\Enums\NoteColor;

/**
 * Paleta de notas aprovada no desenho da M4.
 *
 * O enum ainda contém `clay` por compatibilidade com o modelo da #77; a UI e
 * os endpoints da M4 usam apenas as quatro cores oficiais. Uma nota antiga
 * com `clay` é apresentada como areia.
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

    public static function normalize(NoteColor $color): NoteColor
    {
        return $color === NoteColor::Clay ? NoteColor::Sand : $color;
    }

    /**
     * Valores guardados que a UI deve considerar ao filtrar por uma cor.
     *
     * `clay` é legado: a interface apresenta-o como areia, por isso o filtro
     * de areia tem de o incluir enquanto a limpeza da #90 não chegar.
     *
     * @return list<string>
     */
    public static function storageValuesFor(string $value): array
    {
        if ($value === NoteColor::Sand->value) {
            return [NoteColor::Sand->value, NoteColor::Clay->value];
        }

        return [$value];
    }
}
