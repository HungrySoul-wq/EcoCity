<?php

namespace App\Policies;

use App\Models\EcoEvent;
use App\Models\User;

class EcoEventPolicy
{
    public function create(User $user): bool
    {
        return $user->isOrganizer();
    }

    public function update(User $user, EcoEvent $event): bool
    {
        return $user->isAdmin() || $event->organizer_id === $user->id;
    }

    public function complete(User $user, EcoEvent $event): bool
    {
        return ($user->isAdmin() || $event->organizer_id === $user->id)
            && $event->status === 'published';
    }
}
