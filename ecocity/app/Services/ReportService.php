<?php

namespace App\Services;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Models\Event;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ReportService
{
    /**
     * @return Collection<int, object>
     */
    public function directionStats(?Carbon $fromUtc = null, ?Carbon $toUtc = null): Collection
    {
        return DB::table('directions')
            ->leftJoin('events', function ($join) use ($fromUtc, $toUtc) {
                $join->on('directions.id', '=', 'events.direction_id')
                    ->where('events.status', '=', EventStatus::Completed->value);
                if ($fromUtc) {
                    $join->where('events.starts_at', '>=', $fromUtc->toDateTimeString());
                }
                if ($toUtc) {
                    $join->where('events.ends_at', '<=', $toUtc->toDateTimeString());
                }
            })
            ->leftJoin('event_registrations', function ($join) {
                $join->on('events.id', '=', 'event_registrations.event_id')
                    ->where('event_registrations.status', '=', RegistrationStatus::Confirmed->value);
            })
            ->leftJoin('event_registration_members', 'event_registrations.id', '=', 'event_registration_members.event_registration_id')
            ->leftJoin('event_attendances', 'event_registration_members.id', '=', 'event_attendances.event_registration_member_id')
            ->selectRaw('
                directions.id,
                directions.name,
                COUNT(DISTINCT events.id) AS completed_events_count,
                COUNT(DISTINCT event_registrations.team_id) AS unique_teams_count,
                COUNT(DISTINCT event_registration_members.id) AS registered_participants_count,
                COALESCE(SUM(CASE WHEN event_attendances.attended = 1 THEN 1 ELSE 0 END), 0) AS attended_participants_count
            ')
            ->groupBy('directions.id', 'directions.name')
            ->orderBy('directions.id')
            ->get();
    }

    /**
     * @return Collection<int, object>
     */
    public function topVolunteers(?Carbon $fromUtc = null, ?Carbon $toUtc = null, int $limit = 10): Collection
    {
        $query = DB::table('users')
            ->join('event_registration_members', 'users.id', '=', 'event_registration_members.user_id')
            ->join('event_attendances', function ($join) {
                $join->on('event_registration_members.id', '=', 'event_attendances.event_registration_member_id')
                    ->where('event_attendances.attended', '=', 1);
            })
            ->join('event_registrations', function ($join) {
                $join->on('event_registration_members.event_registration_id', '=', 'event_registrations.id')
                    ->where('event_registrations.status', '=', RegistrationStatus::Confirmed->value);
            })
            ->join('events', function ($join) use ($fromUtc, $toUtc) {
                $join->on('event_registrations.event_id', '=', 'events.id')
                    ->where('events.status', '=', EventStatus::Completed->value);
                if ($fromUtc) {
                    $join->where('events.starts_at', '>=', $fromUtc->toDateTimeString());
                }
                if ($toUtc) {
                    $join->where('events.ends_at', '<=', $toUtc->toDateTimeString());
                }
            })
            ->whereNull('users.blocked_at')
            ->selectRaw('
                users.id,
                users.name,
                users.email,
                COUNT(DISTINCT events.id) AS events_attended,
                COALESCE(SUM(TIMESTAMPDIFF(MINUTE, events.starts_at, events.ends_at)), 0) AS total_minutes
            ')
            ->groupBy('users.id', 'users.name', 'users.email')
            ->orderByDesc('events_attended')
            ->orderByDesc('total_minutes')
            ->orderBy('users.name')
            ->limit($limit);

        return $query->get();
    }

    /**
     * @return Collection<int, object>
     */
    public function eventReportRows(Event $event): Collection
    {
        return DB::table('event_registrations')
            ->join('teams', 'event_registrations.team_id', '=', 'teams.id')
            ->join('event_registration_members', 'event_registrations.id', '=', 'event_registration_members.event_registration_id')
            ->leftJoin('event_attendances', 'event_registration_members.id', '=', 'event_attendances.event_registration_member_id')
            ->where('event_registrations.event_id', $event->id)
            ->where('event_registrations.status', RegistrationStatus::Confirmed->value)
            ->select([
                'teams.name as team_name',
                'event_registration_members.name as participant_name',
                'event_registration_members.email as participant_email',
                'event_registration_members.phone as participant_phone',
                'event_attendances.attended as attended',
            ])
            ->orderBy('teams.name')
            ->orderBy('event_registration_members.id')
            ->get();
    }
}
