<?php

declare(strict_types=1);

namespace App\Enums;

enum UserRole: string
{
    case Admin = 'admin';
    case Breeder = 'breeder';
    case Staff = 'staff';
    case Viewer = 'viewer';
    case Vet = 'vet';

    /**
     * Roles that can sign in via the public mobile app's normal flow.
     *
     * @return array<int, self>
     */
    public static function publicRoles(): array
    {
        return [self::Breeder, self::Viewer, self::Vet];
    }

    /**
     * Roles that gain access to in-app staff mode and the admin panel.
     *
     * @return array<int, self>
     */
    public static function privilegedRoles(): array
    {
        return [self::Admin, self::Staff];
    }

    public function isPrivileged(): bool
    {
        return in_array($this, self::privilegedRoles(), true);
    }
}
