<?php

namespace App\Providers;

use App\Events\EventCompleted;
use App\Events\EventRegistered;
use App\Listeners\LogAuditListener;
use App\Listeners\SendRegistrationNotification;
use App\Models\EcoEvent;
use App\Models\Team;
use App\Policies\EcoEventPolicy;
use App\Policies\TeamPolicy;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Gate::policy(EcoEvent::class, EcoEventPolicy::class);
        Gate::policy(Team::class, TeamPolicy::class);

        Event::listen(EventRegistered::class, SendRegistrationNotification::class);
        Event::listen(EventRegistered::class, [LogAuditListener::class, 'handleEventRegistered']);
        Event::listen(EventCompleted::class, [LogAuditListener::class, 'handleEventCompleted']);
    }
}
