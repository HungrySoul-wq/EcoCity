<?php

namespace App\Services;

use App\Enums\EventStatus;
use App\Models\Event;
use App\Models\EventAttendance;
use App\Models\Team;
use App\Models\User;
use Illuminate\Support\Facades\Cache;

class StatisticsService
{
    public const CACHE_KEY = 'ecocity.public_stats';

    /**
     * @return array{completed_events: int, active_volunteers: int, active_teams: int, total_participations: int}
     */
    public function getPublicStats(): array
    {
        $ttl = now()->addMinutes((int) config('ecocity.stats_cache_minutes', 10));

        return Cache::remember(self::CACHE_KEY, $ttl, function (): array {
            return [
                'completed_events' => Event::where('status', EventStatus::Completed)->count(),
                'active_volunteers' => User::whereNull('blocked_at')->where('is_admin', false)->count(),
                'active_teams' => Team::whereNull('disbanded_at')->count(),
                'total_participations' => EventAttendance::where('attended', true)->count(),
            ];
        });
    }

    public function invalidate(): void
    {
        Cache::forget(self::CACHE_KEY);
    }
}
