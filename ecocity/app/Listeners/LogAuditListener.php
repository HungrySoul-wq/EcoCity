<?php

namespace App\Listeners;

use App\Events\EventCompleted;
use App\Events\EventRegistered;
use App\Services\AuditService;

class LogAuditListener
{
    public function __construct(private AuditService $auditService)
    {
    }

    public function handleEventRegistered(EventRegistered $event): void
    {
        $reg = $event->registration;
        $this->auditService->log(
            userId: $reg->user_id,
            action: 'event.registered',
            auditableType: $reg->event::class,
            auditableId: $reg->eco_event_id,
            metadata: ['registration_id' => $reg->id, 'team_id' => $reg->team_id]
        );
    }

    public function handleEventCompleted(EventCompleted $event): void
    {
        $this->auditService->log(
            userId: $event->event->organizer_id,
            action: 'event.completed',
            auditableType: $event->event::class,
            auditableId: $event->event->id,
            metadata: ['awarded_participants' => $event->awardedCount]
        );
    }
}
