<?php

namespace App\Events;

use App\Models\EcoEvent;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class EventCompleted
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public EcoEvent $event,
        public int $awardedCount
    ) {
    }
}
