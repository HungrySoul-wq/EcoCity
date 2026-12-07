<?php

namespace App\Policies;

use App\Models\EventRegistration;
use App\Models\TeamMembership;
use App\Models\User;

class EventRegistrationPolicy
{
    public function register(User $user): bool
    {
        if ($user->isAdmin() || $user->isBlocked()) {
            return false;
        }

        return TeamMembership::query()
            ->where('user_id', $user->id)
            ->where('is_captain', true)
            ->whereNull('ended_at')
            ->exists();
    }

    public function cancel(User $user, EventRegistration $registration): bool
    {
        if ($user->isAdmin() || $user->isBlocked()) {
            return false;
        }

        return TeamMembership::query()
            ->where('team_id', $registration->team_id)
            ->where('user_id', $user->id)
            ->where('is_captain', true)
            ->whereNull('ended_at')
            ->exists();
    }

    public function exclude(User $user, EventRegistration $registration): bool
    {
        return $user->isAdmin();
    }
}
