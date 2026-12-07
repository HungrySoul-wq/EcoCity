<?php

namespace App\Policies;

use App\Enums\EventStatus;
use App\Models\Event;
use App\Models\User;

class EventPolicy
{
    public function create(User $user): bool
    {
        return $user->is_admin;
    }

    public function update(User $user, Event $event): bool
    {
        return $user->is_admin && ! in_array($event->status, [EventStatus::Completed, EventStatus::Cancelled], true);
    }

    public function delete(User $user, Event $event): bool
    {
        return $user->is_admin && $event->status === EventStatus::Draft;
    }

    public function changeStatus(User $user, Event $event): bool
    {
        return $user->is_admin;
    }
}
