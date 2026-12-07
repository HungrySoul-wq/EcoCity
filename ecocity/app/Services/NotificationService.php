<?php

namespace App\Services;

use App\Models\Notification;
use App\Models\Team;
use App\Models\User;

class NotificationService
{
    public function notifyUser(User|int $user, string $title, string $body, ?string $url = null): Notification
    {
        $userId = $user instanceof User ? $user->id : $user;

        return Notification::create([
            'user_id' => $userId,
            'title' => $title,
            'body' => $body,
            'url' => $url,
        ]);
    }

    public function notifyTeamMembers(Team $team, string $title, string $body, ?string $url = null, ?int $exceptUserId = null): void
    {
        $memberships = $team->activeMemberships()->get();
        foreach ($memberships as $m) {
            if ($exceptUserId !== null && $m->user_id === $exceptUserId) {
                continue;
            }
            $this->notifyUser($m->user_id, $title, $body, $url);
        }
    }

    public function notifyAdmins(string $title, string $body, ?string $url = null): void
    {
        $admins = User::where('is_admin', true)->whereNull('blocked_at')->pluck('id');
        foreach ($admins as $adminId) {
            $this->notifyUser((int) $adminId, $title, $body, $url);
        }
    }
}
