<?php

namespace App\Enums;

/**
 * Cores de nota da M4.
 *
 * Os valores persistidos continuam estáveis; a apresentação segue a paleta
 * editorial aprovada para a interface da leitora.
 */
enum NoteColor: string
{
    case Ivory = 'ivory';
    case Sand = 'sand';
    case Cocoa = 'cocoa';
    case Espresso = 'espresso';

    public function label(): string
    {
        return match ($this) {
            self::Ivory => 'Rosa',
            self::Sand => 'Pêssego',
            self::Cocoa => 'Framboesa',
            self::Espresso => 'Ameixa',
        };
    }

    /**
     * Valor usado pela interface para o ponto/realce da nota.
     */
    public function hex(): string
    {
        return match ($this) {
            self::Ivory => '#FFC2D4',
            self::Sand => '#FF9A62',
            self::Cocoa => '#C2185B',
            self::Espresso => '#2E0F33',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        $options = [];

        foreach (self::cases() as $color) {
            $options[$color->value] = $color->label();
        }

        return $options;
    }

    public static function default(): self
    {
        return self::Sand;
    }
}
