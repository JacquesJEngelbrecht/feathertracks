<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Clutch;
use App\Models\User;

class ClutchPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Clutch $clutch): bool
    {
        return $this->owns($user, $clutch) || $user->role === UserRole::Admin;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, Clutch $clutch): bool
    {
        return $this->owns($user, $clutch) || $user->role === UserRole::Admin;
    }

    public function delete(User $user, Clutch $clutch): bool
    {
        return $this->owns($user, $clutch) || $user->role === UserRole::Admin;
    }

    public function restore(User $user, Clutch $clutch): bool
    {
        return $this->owns($user, $clutch) || $user->role === UserRole::Admin;
    }

    private function owns(User $user, Clutch $clutch): bool
    {
        return $clutch->pair->user_id === $user->id;
    }
}
