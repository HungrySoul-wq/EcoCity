<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function manage(User $actor): bool
    {
        return $actor->is_admin;
    }

    public function block(User $actor, User $target): bool
    {
        return $actor->is_admin && $actor->id !== $target->id && ! $target->is_admin;
    }
}
