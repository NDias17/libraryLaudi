<?php

namespace App\Enums;

enum EbookStatus: string
{
    case Rascunho = 'rascunho';
    case AProcessar = 'a_processar';
    case Falhou = 'falhou';
    case Publicado = 'publicado';

    public function label(): string
    {
        return match ($this) {
            self::Rascunho => 'Rascunho',
            self::AProcessar => 'A processar',
            self::Falhou => 'Falhou',
            self::Publicado => 'Publicado',
        };
    }

    /**
     * Cor usada pelos badges do painel.
     */
    public function color(): string
    {
        return match ($this) {
            self::Rascunho => 'gray',
            self::AProcessar => 'warning',
            self::Falhou => 'danger',
            self::Publicado => 'success',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        $options = [];

        foreach (self::cases() as $status) {
            $options[$status->value] = $status->label();
        }

        return $options;
    }

    public function isPublished(): bool
    {
        return $this === self::Publicado;
    }
}
