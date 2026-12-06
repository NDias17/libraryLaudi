<?php

namespace App\Enums;

/**
 * Cores de nota da M4.
 *
 * As quatro cores são as da Laudi Maison: marfim, areia, cacau e escuro.
 * O desenho da #76 pode ajustar os valores sem mudar os nomes persistidos.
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
            self::Ivory => 'Marfim',
            self::Sand => 'Areia',
            self::Cocoa => 'Cacau',
            self::Espresso => 'Escuro',
        };
    }

    /**
     * Valor usado pela interface para o ponto/realce da nota.
     */
    public function hex(): string
    {
        return match ($this) {
            self::Ivory => '#F9F5E9',
            self::Sand => '#EFDFC6',
            self::Cocoa => '#513B2D',
            self::Espresso => '#2A1C13',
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
