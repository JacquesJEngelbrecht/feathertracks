<?php

declare(strict_types=1);

namespace App\Enums;

enum HealthEventType: string
{
    case Vaccination = 'vaccination';
    case Illness = 'illness';
    case Treatment = 'treatment';
    case Injury = 'injury';
    case Observation = 'observation';
    case Weight = 'weight';

    public function label(): string
    {
        return match ($this) {
            self::Vaccination => 'Vaccination',
            self::Illness => 'Illness',
            self::Treatment => 'Treatment',
            self::Injury => 'Injury',
            self::Observation => 'Observation',
            self::Weight => 'Weight',
        };
    }
}
