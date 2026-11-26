<?php

namespace App\Enums;

enum UserRole: string
{
    case Leitor = 'leitor';
    case Admin = 'admin';
    case Developer = 'developer';

    public function label(): string
    {
        return match ($this) {
            self::Leitor => 'Leitor',
            self::Admin => 'Administrador',
            self::Developer => 'Developer',
        };
    }

    public function canAccessPanel(): bool
    {
        return in_array($this, [self::Admin, self::Developer], true);
    }
}
