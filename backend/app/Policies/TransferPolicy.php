<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\TransferStatus;
use App\Enums\UserRole;
use App\Models\Transfer;
use App\Models\User;

class TransferPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Transfer $transfer): bool
    {
        return $user->role === UserRole::Admin
            || $transfer->from_user_id === $user->id
            || $transfer->to_user_id === $user->id;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, Transfer $transfer): bool
    {
        return $user->role === UserRole::Admin;
    }

    public function delete(User $user, Transfer $transfer): bool
    {
        return $user->role === UserRole::Admin;
    }

    public function complete(User $user, Transfer $transfer): bool
    {
        if ($transfer->status !== TransferStatus::Pending) {
            return false;
        }

        return $transfer->from_user_id === $user->id || $user->role === UserRole::Admin;
    }

    public function cancel(User $user, Transfer $transfer): bool
    {
        if ($transfer->status !== TransferStatus::Pending) {
            return false;
        }

        return $transfer->from_user_id === $user->id || $user->role === UserRole::Admin;
    }
}
