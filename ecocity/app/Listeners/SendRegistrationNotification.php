<?php

namespace App\Listeners;

use App\Events\EventRegistered;
use App\Models\UserNotification;
use Illuminate\Contracts\Queue\ShouldQueue;

class SendRegistrationNotification implements ShouldQueue
{
    public function handle(EventRegistered $event): void
    {
        $registration = $event->registration->loadMissing(['event', 'user']);

        UserNotification::create([
            'user_id' => $registration->user_id,
            'title' => 'Вы записаны на эко-акцию!',
            'body' => "Мероприятие «{$registration->event->title}» ({$registration->event->location}) состоится {$registration->event->starts_at->format('d.m.Y H:i')}.",
        ]);
    }
}
