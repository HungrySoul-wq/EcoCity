<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Auth\Access\Response;
use Illuminate\Notifications\DatabaseNotification;

class NotificationPolicy
{
    public function markAsRead(User $user, DatabaseNotification $notification): Response
    {
        if (
            $notification->notifiable_type === User::class
            && (int) $notification->notifiable_id === (int) $user->id
        ) {
            return Response::allow();
        }

        return Response::denyWithStatus(404);
    }
}
