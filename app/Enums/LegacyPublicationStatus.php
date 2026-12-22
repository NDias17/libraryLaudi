<?php

declare(strict_types=1);

namespace App\Enums;

enum LegacyPublicationStatus: string
{
    case Unclassified = 'unclassified';
    case PreviouslyPublished = 'previously_published';
    case NeverPublished = 'never_published';

    public function label(): string
    {
        return match ($this) {
            self::Unclassified => 'Por classificar',
            self::PreviouslyPublished => 'Já publicado antes da M6',
            self::NeverPublished => 'Nunca publicado',
        };
    }
}
