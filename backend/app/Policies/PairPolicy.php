<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Pair;
use App\Models\User;

class PairPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Pair $pair): bool
    {
        return $this->owns($user, $pair) || $user->role === UserRole::Admin;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, Pair $pair): bool
    {
        return $this->owns($user, $pair) || $user->role === UserRole::Admin;
    }

    public function delete(User $user, Pair $pair): bool
    {
        return $this->owns($user, $pair) || $user->role === UserRole::Admin;
    }

    public function restore(User $user, Pair $pair): bool
    {
        return $this->owns($user, $pair) || $user->role === UserRole::Admin;
    }

    private function owns(User $user, Pair $pair): bool
    {
        return $pair->user_id === $user->id;
    }
}
