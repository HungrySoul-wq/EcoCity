<?php

namespace App\Services;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\EventRegistrationMember;
use App\Models\Team;
use Illuminate\Validation\ValidationException;

class TeamEventCompositionService
{
    public function __construct(
        private readonly WaitlistService $waitlistService,
    ) {}

    /**
     * Synchronize active event registrations when team composition changes.
     * Must be executed inside an active DB transaction.
     */
    public function syncOnTeamSizeChange(Team $team, int $newSize): void
    {
        $activeRegistrations = EventRegistration::where('team_id', $team->id)
            ->whereIn('status', [RegistrationStatus::Confirmed->value, RegistrationStatus::Waitlist->value])
            ->with('event')
            ->get();

        if ($activeRegistrations->isEmpty()) {
            return;
        }

        // Lock events in ascending ID order (canonical lock order)
        $eventIds = $activeRegistrations->pluck('event_id')->unique()->sort()->values()->all();
        $lockedEvents = Event::whereIn('id', $eventIds)
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        foreach ($lockedEvents as $event) {
            if ($event->status === EventStatus::RegistrationClosed) {
                throw ValidationException::withMessages([
                    'team' => __('ecocity.composition_closed_registration', ['event' => $event->title]),
                ]);
            }
        }

        $memberships = $team->activeMemberships()->with('user')->orderBy('id')->get();
        $minTeamSize = (int) config('ecocity.min_team_size', 2);

        foreach ($lockedEvents as $event) {
            if ($event->status !== EventStatus::RegistrationOpen) {
                continue;
            }

            $allEventRegs = EventRegistration::where('event_id', $event->id)
                ->whereIn('status', [RegistrationStatus::Confirmed->value, RegistrationStatus::Waitlist->value])
                ->orderBy('event_id')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            $teamReg = $allEventRegs->firstWhere('team_id', $team->id);
            if (! $teamReg) {
                continue;
            }

            $oldCount = $teamReg->people_count;

            if ($newSize < $minTeamSize) {
                $teamReg->status = RegistrationStatus::CancelledByTeam;
                $teamReg->cancelled_at = now('UTC');
                $teamReg->queue_position = null;
                $teamReg->save();
                EventRegistrationMember::where('event_registration_id', $teamReg->id)->delete();

                $this->waitlistService->promote($event);
                continue;
            }

            if ($teamReg->status === RegistrationStatus::Confirmed) {
                $otherOccupied = $allEventRegs
                    ->where('status', RegistrationStatus::Confirmed)
                    ->where('id', '!=', $teamReg->id)
                    ->sum('people_count');

                $availableForTeam = $event->max_participants - $otherOccupied;
                if ($newSize > $availableForTeam) {
                    throw ValidationException::withMessages([
                        'team' => __('ecocity.composition_limit_exceeded', [
                            'event' => $event->title,
                            'available' => max(0, $availableForTeam),
                            'required' => $newSize,
                        ]),
                    ]);
                }

                $teamReg->people_count = $newSize;
                $teamReg->save();

                EventRegistrationMember::where('event_registration_id', $teamReg->id)->delete();
                foreach ($memberships as $m) {
                    EventRegistrationMember::create([
                        'event_registration_id' => $teamReg->id,
                        'user_id' => $m->user_id,
                        'name' => $m->user->name,
                        'email' => $m->user->email,
                        'phone' => $m->user->phone,
                    ]);
                }

                if ($newSize < $oldCount) {
                    $this->waitlistService->promote($event);
                }
            } elseif ($teamReg->status === RegistrationStatus::Waitlist) {
                $teamReg->people_count = $newSize;
                $teamReg->save();
                if ($newSize < $oldCount) {
                    $this->waitlistService->promote($event);
                }
            }
        }
    }
}
