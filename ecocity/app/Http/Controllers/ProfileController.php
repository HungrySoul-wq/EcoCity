<?php

namespace App\Http\Controllers;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Http\Requests\Auth\UpdatePasswordRequest;
use App\Http\Requests\Auth\UpdateProfileRequest;
use App\Models\EventRegistration;
use App\Models\EventRegistrationMember;
use App\Services\AuditService;
use App\Support\PhoneHelper;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function show(Request $request): View
    {
        $user = $request->user();
        $activeMembership = $user->activeMembership()->with('team.activeMemberships.user')->first();
        $team = $activeMembership?->team;

        $pastMemberships = $user->memberships()
            ->with('team')
            ->whereNotNull('ended_at')
            ->orderByDesc('ended_at')
            ->get();

        $upcomingRegistrations = collect();
        if ($team) {
            $upcomingRegistrations = EventRegistration::with('event.direction')
                ->where('team_id', $team->id)
                ->whereIn('status', [RegistrationStatus::Confirmed->value, RegistrationStatus::Waitlist->value])
                ->whereHas('event', fn ($q) => $q->whereIn('status', [
                    EventStatus::RegistrationOpen->value,
                    EventStatus::RegistrationClosed->value,
                ]))
                ->get();
        }

        $participations = EventRegistrationMember::with([
            'registration.event.direction',
            'registration.team',
            'attendance',
        ])
            ->where('user_id', $user->id)
            ->whereHas('registration', function ($q) {
                $q->where('status', RegistrationStatus::Confirmed->value)
                    ->whereHas('event', fn ($eq) => $eq->where('status', EventStatus::Completed->value));
            })
            ->orderByDesc('id')
            ->get();

        $attendedMinutes = $participations
            ->filter(fn ($p) => $p->attendance?->attended)
            ->sum(fn ($p) => $p->registration->event->durationMinutes());

        $attendedCount = $participations
            ->filter(fn ($p) => $p->attendance?->attended)
            ->count();

        return view('profile.show', compact(
            'user',
            'activeMembership',
            'team',
            'pastMemberships',
            'upcomingRegistrations',
            'participations',
            'attendedCount',
            'attendedMinutes'
        ));
    }

    public function update(UpdateProfileRequest $request, AuditService $audit): RedirectResponse
    {
        $user = $request->user();
        $old = ['name' => $user->name, 'phone' => $user->phone];

        $user->name = trim($request->validated('name'));
        $user->phone = PhoneHelper::normalize($request->validated('phone'));
        $user->save();

        $audit->log($user, 'profile.updated', $user, $old, ['name' => $user->name, 'phone' => $user->phone]);

        return redirect()->route('profile.show')->with('success', 'Данные профиля обновлены.');
    }

    public function showPasswordForm(): View
    {
        return view('profile.password');
    }

    public function updatePassword(UpdatePasswordRequest $request, AuditService $audit): RedirectResponse
    {
        $user = $request->user();
        $user->password = $request->validated('password');
        $user->must_change_password = false;
        $user->save();

        $request->session()->regenerate();
        $audit->log($user, 'profile.password_changed', $user);

        return redirect()->route('profile.show')->with('success', 'Пароль успешно изменён.');
    }
}
