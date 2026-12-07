<?php

namespace App\Policies;

use App\Models\Team;
use App\Models\User;

class TeamPolicy
{
    public function update(User $user, Team $team): bool
    {
        return ! $team->isDisbanded() && $user->isCaptainOf($team);
    }

    public function disband(User $user, Team $team): bool
    {
        return ! $team->isDisbanded() && ($user->isCaptainOf($team) || $user->is_admin);
    }

    public function manageMembers(User $user, Team $team): bool
    {
        return ! $team->isDisbanded() && $user->isCaptainOf($team);
    }
}
