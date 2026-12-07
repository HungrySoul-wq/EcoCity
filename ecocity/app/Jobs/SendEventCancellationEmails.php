<?php

namespace App\Jobs;

use App\Mail\EventCancelledMail;
use App\Models\Event;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;

class SendEventCancellationEmails implements ShouldQueue
{
    use Queueable;

    /**
     * @param  array<int, array{email: string, name: string, team_name: string}>  $recipients
     */
    public function __construct(
        public readonly int $eventId,
        public readonly array $recipients,
    ) {}

    public function handle(): void
    {
        $event = Event::find($this->eventId);
        if (! $event) {
            return;
        }

        foreach ($this->recipients as $recipient) {
            Mail::to($recipient['email'])->send(
                new EventCancelledMail($event, $recipient['name'], $recipient['team_name'])
            );
        }
    }
}
