<?php

namespace App\Enums;

enum CouponStatus: string
{
    case Reservado = 'reservado';
    case Usado = 'usado';

    public function label(): string
    {
        return match ($this) {
            self::Reservado => 'Reservado',
            self::Usado => 'Usado',
        };
    }
}
