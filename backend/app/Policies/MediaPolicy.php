<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Bird;
use App\Models\Clutch;
use App\Models\HealthEvent;
use App\Models\Media;
use App\Models\User;

class MediaPolicy
{
    public function view(User $user, Media $media): bool
    {
        return $this->ownsParent($user, $media);
    }

    public function delete(User $user, Media $media): bool
    {
        return $this->ownsParent($user, $media);
    }

    public function update(User $user, Media $media): bool
    {
        return $this->ownsParent($user, $media);
    }

    private function ownsParent(User $user, Media $media): bool
    {
        if ($user->role === UserRole::Admin) {
            return true;
        }

        $parent = $media->model;

        return match (true) {
            $parent instanceof Bird => $parent->user_id === $user->id,
            $parent instanceof HealthEvent => $parent->bird->user_id === $user->id,
            $parent instanceof Clutch => $parent->pair->user_id === $user->id,
            default => false,
        };
    }
}
