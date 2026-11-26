<?php

namespace App\Enums;

enum EbookStatus: string
{
    case Rascunho = 'rascunho';
    case AProcessar = 'a_processar';
    case Publicado = 'publicado';

    public function label(): string
    {
        return match ($this) {
            self::Rascunho => 'Rascunho',
            self::AProcessar => 'A processar',
            self::Publicado => 'Publicado',
        };
    }

    public function isPublished(): bool
    {
        return $this === self::Publicado;
    }
}
