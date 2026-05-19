<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Bird;
use App\Models\User;

class BirdPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Bird $bird): bool
    {
        return $this->owns($user, $bird) || $user->role === UserRole::Admin;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, Bird $bird): bool
    {
        return $this->owns($user, $bird) || $user->role === UserRole::Admin;
    }

    public function delete(User $user, Bird $bird): bool
    {
        return $this->owns($user, $bird) || $user->role === UserRole::Admin;
    }

    public function restore(User $user, Bird $bird): bool
    {
        return $this->owns($user, $bird) || $user->role === UserRole::Admin;
    }

    private function owns(User $user, Bird $bird): bool
    {
        return $bird->user_id === $user->id;
    }
}
