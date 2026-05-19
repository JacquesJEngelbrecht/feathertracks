<?php

declare(strict_types=1);

namespace App\Enums;

enum BirdStatus: string
{
    case Alive = 'alive';
    case Sold = 'sold';
    case Deceased = 'deceased';
    case Lost = 'lost';

    public function label(): string
    {
        return match ($this) {
            self::Alive => 'Alive',
            self::Sold => 'Sold',
            self::Deceased => 'Deceased',
            self::Lost => 'Lost',
        };
    }
}
