<?php

namespace App\Services;

use App\Enums\EventRegistrationStatus;
use App\Enums\EventStatus;
use App\Enums\UserRole;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\Team;
use App\Models\User;
use App\Models\VolunteerApplication;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class DashboardStatisticsService
{
    public const CACHE_KEY = 'ecocity:public_stats';

    public function getPublicStatistics(): array
    {
        $minutes = max(1, (int) config('ecocity.stats_cache_minutes', 10));

        return Cache::remember(
            self::CACHE_KEY,
            now()->addMinutes($minutes),
            function (): array {
                $usersCount = User::query()
                    ->where('role', UserRole::USER->value)
                    ->whereNull('blocked_at')
                    ->count();

                $teamsCount = Team::query()
                    ->whereNull('disbanded_at')
                    ->count();

                $completedEventsCount = Event::query()
                    ->where('status', EventStatus::COMPLETED->value)
                    ->count();

                $attendedVolunteersCount = (int) DB::table('event_attendances as ea')
                    ->join(
                        'event_registration_members as erm',
                        'erm.id',
                        '=',
                        'ea.event_registration_member_id'
                    )
                    ->join(
                        'event_registrations as er',
                        'er.id',
                        '=',
                        'erm.event_registration_id'
                    )
                    ->join('events as e', 'e.id', '=', 'er.event_id')
                    ->where('ea.attended', true)
                    ->where('e.status', EventStatus::COMPLETED->value)
                    ->where('er.status', EventRegistrationStatus::CONFIRMED->value)
                    ->count();

                return [
                    'users_count' => $usersCount,
                    'teams_count' => $teamsCount,
                    'completed_events_count' => $completedEventsCount,
                    'attended_volunteers_count' => $attendedVolunteersCount,
                ];
            }
        );
    }

    public function clearPublicStatsCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    public function getStatistics(): array
    {
        $eventStatuses = [];

        foreach (EventStatus::cases() as $status) {
            $eventStatuses[$status->value] = Event::query()
                ->where('status', $status->value)
                ->count();
        }

        return [
            'public' => $this->getPublicStatistics(),
            'users' => [
                'total' => User::query()->count(),
                'active' => User::query()->whereNull('blocked_at')->count(),
                'blocked' => User::query()->whereNotNull('blocked_at')->count(),
            ],

            'teams' => [
                'total' => Team::query()->whereNull('disbanded_at')->count(),
                'disbanded' => Team::query()->whereNotNull('disbanded_at')->count(),
            ],

            'events' => [
                'total' => Event::query()->count(),
                'by_status' => $eventStatuses,
                'upcoming' => Event::query()
                    ->where('starts_at', '>', now())
                    ->whereNotIn('status', [
                        EventStatus::DRAFT->value,
                        EventStatus::CANCELLED->value,
                    ])
                    ->count(),
            ],

            'registrations' => [
                'confirmed' => EventRegistration::query()
                    ->where('status', EventRegistrationStatus::CONFIRMED->value)
                    ->count(),

                'waitlist' => EventRegistration::query()
                    ->where('status', EventRegistrationStatus::WAITLIST->value)
                    ->count(),
            ],

            'volunteer_applications' => [
                'total' => VolunteerApplication::query()->count(),
                'pending' => VolunteerApplication::query()
                    ->where('status', 'pending')
                    ->count(),
            ],

            'recent_events' => Event::query()
                ->with('direction')
                ->latest('created_at')
                ->limit(5)
                ->get(),

            'recent_volunteer_applications' => VolunteerApplication::query()
                ->with('preferredDirection')
                ->latest()
                ->limit(5)
                ->get(),

            'registrations_by_status' => DB::table('event_registrations')
                ->select('status', DB::raw('COUNT(*) as total'))
                ->groupBy('status')
                ->pluck('total', 'status')
                ->all(),
        ];
    }
}
