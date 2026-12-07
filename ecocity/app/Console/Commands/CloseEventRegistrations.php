<?php

namespace App\Console\Commands;

use App\Services\EventStatusService;
use Illuminate\Console\Command;

class CloseEventRegistrations extends Command
{
    protected $signature = 'events:close-registrations';

    protected $description = 'Автоматически закрывает регистрацию на мероприятия, у которых истёк период регистрации';

    public function handle(EventStatusService $eventStatusService): int
    {
        $processed = $eventStatusService->closeExpiredRegistrations();

        $this->info("Обработано мероприятий: {$processed}");

        return self::SUCCESS;
    }
}
