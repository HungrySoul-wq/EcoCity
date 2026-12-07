<?php

namespace App\Http\Controllers;

use App\Enums\EventStatus;
use App\Http\Requests\Event\ChangeEventStatusRequest;
use App\Models\Event;
use App\Services\EventStatusService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;

class EventStatusController extends Controller
{
    public function __construct(
        private readonly EventStatusService $statuses
    ) {}

    public function update(
        ChangeEventStatusRequest $request,
        int $event
    ): RedirectResponse {
        abort_unless($request->user()?->isAdmin(), 403);

        $eventModel = Event::query()->findOrFail($event);

        $data = $request->validated();

        $newStatus = EventStatus::tryFrom($data['status']);

        if ($newStatus === null) {
            throw ValidationException::withMessages([
                'status' => 'Указан неизвестный статус мероприятия.',
            ]);
        }

        $this->statuses->change(
            event: $eventModel,
            newStatus: $newStatus,
            actor: $request->user(),
            comment: $data['comment'] ?? null,
        );

        return redirect()
            ->route('events.show', $eventModel)
            ->with('success', 'Статус мероприятия изменён.');
    }
}
