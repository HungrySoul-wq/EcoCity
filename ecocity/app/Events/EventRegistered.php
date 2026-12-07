<?php

namespace App\Events;

use App\Models\EventRegistration;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class EventRegistered
{
    use Dispatchable, SerializesModels;

    public function __construct(public EventRegistration $registration)
    {
    }
}
