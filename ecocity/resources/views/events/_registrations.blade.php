@php
    use App\Enums\EventRegistrationStatus;
    use App\Support\DateTimeHelper;
@endphp

<section class="card section-block">
    <h2>Все регистрации команд</h2>

    @if ($event->registrations->isEmpty())
        <p>Регистраций пока нет.</p>
    @else
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Команда</th>
                        <th>Статус</th>
                        <th>Участники</th>
                        <th>Состав (снимок)</th>
                        <th>Действия</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($event->registrations as $registration)
                        @php
                            $regStatus = EventRegistrationStatus::from($registration->status);
                        @endphp
                        <tr>
                            <td>
                                <strong>{{ $registration->team?->name ?? '—' }}</strong>
                                @if ($registration->queue_position !== null)
                                    <br><span class="form-hint">Очередь: №{{ $registration->queue_position }}</span>
                                @endif
                            </td>
                            <td>
                                <x-status-badge :status="$registration->status" :label="$regStatus->label()" />
                                @if ($registration->cancellation_reason)
                                    <div class="form-hint">Причина: {{ $registration->cancellation_reason }}</div>
                                @endif
                            </td>
                            <td>{{ $registration->people_count }}</td>
                            <td>
                                @if ($registration->members->isEmpty())
                                    —
                                @else
                                    <ul style="margin: 0; padding-left: 1.1rem;">
                                        @foreach ($registration->members as $member)
                                            <li>{{ $member->name }} ({{ $member->email }})</li>
                                        @endforeach
                                    </ul>
                                @endif
                            </td>
                            <td>
                                @if ($regStatus->isActive())
                                    <form method="POST" action="{{ route('events.registrations.exclude', [$event, $registration]) }}" class="form-stack">
                                        @csrf
                                        @method('DELETE')
                                        <label for="exclude-reason-{{ $registration->id }}" class="sr-only">Причина исключения</label>
                                        <input
                                            id="exclude-reason-{{ $registration->id }}"
                                            type="text"
                                            name="reason"
                                            required
                                            minlength="10"
                                            placeholder="Причина (от 10 симв.)"
                                            class="form-control"
                                        >
                                        <button type="submit" class="btn btn-danger btn-sm">Исключить команду</button>
                                    </form>
                                @else
                                    —
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>
