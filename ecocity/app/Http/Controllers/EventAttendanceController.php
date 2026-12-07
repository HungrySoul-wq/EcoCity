<?php

namespace App\Http\Controllers;

use App\Http\Requests\Event\StoreEventAttendanceRequest;
use App\Models\Event;
use App\Services\EventAttendanceService;
use Illuminate\Http\RedirectResponse;

class EventAttendanceController extends Controller
{
    public function __construct(
        private readonly EventAttendanceService $attendance
    ) {}

    public function store(
        StoreEventAttendanceRequest $request,
        int $event
    ): RedirectResponse {
        abort_unless($request->user()?->isAdmin(), 403);

        $eventModel = Event::query()->findOrFail($event);

        $data = $request->validated();

        $savedCount = $this->attendance->save(
            event: $eventModel,
            attendance: $data['attendance'],
            administrator: $request->user(),
        );

        return redirect()
            ->route('events.show', $eventModel)
            ->with(
                'success',
                "Посещаемость сохранена. Обновлено записей: {$savedCount}."
            );
    }
}
