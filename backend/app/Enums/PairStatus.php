<?php

declare(strict_types=1);

namespace App\Enums;

enum PairStatus: string
{
    case Active = 'active';
    case Disbanded = 'disbanded';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Active',
            self::Disbanded => 'Disbanded',
        };
    }
}
