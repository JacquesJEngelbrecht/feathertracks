<?php

declare(strict_types=1);

namespace App\Enums;

enum ActivityEvent: string
{
    case BirdCreated = 'bird.created';
    case PairCreated = 'pair.created';
    case ClutchRecorded = 'clutch.recorded';
    case ClutchHatched = 'clutch.hatched';
    case HealthEventRecorded = 'health_event.recorded';
    case TransferInitiated = 'transfer.initiated';
    case TransferCompleted = 'transfer.completed';
    case TransferCancelled = 'transfer.cancelled';

    public function label(): string
    {
        return match ($this) {
            self::BirdCreated => 'Bird added',
            self::PairCreated => 'Pair created',
            self::ClutchRecorded => 'Clutch recorded',
            self::ClutchHatched => 'Clutch hatched',
            self::HealthEventRecorded => 'Health event recorded',
            self::TransferInitiated => 'Transfer initiated',
            self::TransferCompleted => 'Transfer completed',
            self::TransferCancelled => 'Transfer cancelled',
        };
    }
}
