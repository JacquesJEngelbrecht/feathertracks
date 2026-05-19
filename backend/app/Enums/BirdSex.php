<?php

declare(strict_types=1);

namespace App\Enums;

enum BirdSex: string
{
    case Male = 'male';
    case Female = 'female';
    case Unknown = 'unknown';

    public function label(): string
    {
        return match ($this) {
            self::Male => 'Male',
            self::Female => 'Female',
            self::Unknown => 'Unknown',
        };
    }
}
