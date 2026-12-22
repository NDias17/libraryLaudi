<?php

namespace App\Enums;

enum MedalType: string
{
    case Sequencia = 'sequencia';
    case Volume = 'volume';
    case Marco = 'marco';

    public function label(): string
    {
        return match ($this) {
            self::Sequencia => 'Sequência',
            self::Volume => 'Volume',
            self::Marco => 'Marco',
        };
    }
}
