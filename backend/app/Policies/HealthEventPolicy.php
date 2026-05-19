<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\HealthEvent;
use App\Models\User;

class HealthEventPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, HealthEvent $event): bool
    {
        return $this->owns($user, $event) || $user->role === UserRole::Admin;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, HealthEvent $event): bool
    {
        return $this->owns($user, $event) || $user->role === UserRole::Admin;
    }

    public function delete(User $user, HealthEvent $event): bool
    {
        return $this->owns($user, $event) || $user->role === UserRole::Admin;
    }

    public function restore(User $user, HealthEvent $event): bool
    {
        return $this->owns($user, $event) || $user->role === UserRole::Admin;
    }

    private function owns(User $user, HealthEvent $event): bool
    {
        return $event->bird->user_id === $user->id;
    }
}
