<?php

declare(strict_types=1);

namespace App\Enums;

enum MutationInheritance: string
{
    case AutosomalRecessive = 'autosomal_recessive';
    case AutosomalDominant = 'autosomal_dominant';
    case SexLinkedRecessive = 'sex_linked_recessive';
    case SexLinkedDominant = 'sex_linked_dominant';
    case Codominant = 'codominant';

    public function label(): string
    {
        return match ($this) {
            self::AutosomalRecessive => 'Autosomal recessive',
            self::AutosomalDominant => 'Autosomal dominant',
            self::SexLinkedRecessive => 'Sex-linked recessive',
            self::SexLinkedDominant => 'Sex-linked dominant',
            self::Codominant => 'Codominant',
        };
    }
}
