<?php

declare(strict_types=1);

namespace App\Enums;

enum ClutchStatus: string
{
    case Incubating = 'incubating';
    case Hatched = 'hatched';
    case Abandoned = 'abandoned';
    case Failed = 'failed';

    public function label(): string
    {
        return match ($this) {
            self::Incubating => 'Incubating',
            self::Hatched => 'Hatched',
            self::Abandoned => 'Abandoned',
            self::Failed => 'Failed',
        };
    }
}
