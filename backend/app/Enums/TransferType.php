<?php

declare(strict_types=1);

namespace App\Enums;

enum TransferType: string
{
    case Sale = 'sale';
    case Gift = 'gift';
    case Loan = 'loan';
    case Loss = 'loss';
    case Death = 'death';

    public function label(): string
    {
        return match ($this) {
            self::Sale => 'Sale',
            self::Gift => 'Gift',
            self::Loan => 'Loan',
            self::Loss => 'Loss',
            self::Death => 'Death',
        };
    }

    public function requiresRecipient(): bool
    {
        return match ($this) {
            self::Sale, self::Gift, self::Loan => true,
            self::Loss, self::Death => false,
        };
    }
}
