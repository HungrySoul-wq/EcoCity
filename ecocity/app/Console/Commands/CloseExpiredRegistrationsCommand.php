<?php

namespace App\Console\Commands;

use App\Enums\EventStatus;
use App\Models\Event;
use App\Services\EventStatusService;
use Illuminate\Console\Command;

class CloseExpiredRegistrationsCommand extends Command
{
    protected $signature = 'events:close-registrations';

    protected $description = 'Автоматически закрывает регистрацию на мероприятия, у которых истёк срок регистрации.';

    public function handle(EventStatusService $statusService): int
    {
        $now = now('UTC');
        $events = Event::where('status', EventStatus::RegistrationOpen)
            ->where('registration_ends_at', '<=', $now)
            ->get();

        $closedCount = 0;
        foreach ($events as $event) {
            try {
                $statusService->changeStatus(
                    $event,
                    EventStatus::RegistrationClosed,
                    null,
                    'Автоматическое закрытие регистрации по расписанию'
                );
                $closedCount++;
            } catch (\Throwable $e) {
                $this->error("Ошибка закрытия мероприятия #{$event->id}: {$e->getMessage()}");
            }
        }

        $this->info("Закрыто регистраций: {$closedCount}");

        return self::SUCCESS;
    }
}
