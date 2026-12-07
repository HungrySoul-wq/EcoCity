@php
    use App\Support\DateTimeHelper;
@endphp

<section class="card section-block">
    <div class="section-header">
        <div>
            <h2>Отметка присутствия участников</h2>
            <p>
                @if ($attendanceEditable)
                    Отметки можно редактировать в течение 7 дней после окончания мероприятия (до {{ DateTimeHelper::format($event->ends_at->copy()->addDays(7)) }}).
                @else
                    Срок изменения отметок истёк. Доступен только просмотр.
                @endif
            </p>
        </div>
        <a href="{{ route('reports.events.export', $event) }}" class="btn btn-secondary btn-sm">Экспорт CSV</a>
    </div>

    @if ($attendanceParticipants->isEmpty())
        <p>В подтверждённых регистрациях нет участников.</p>
    @else
        <form method="POST" action="{{ route('events.attendance.store', $event) }}" class="form-stack">
            @csrf
            @method('PUT')

            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Участник</th>
                            <th>Команда</th>
                            <th>Email</th>
                            <th>Присутствовал</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($attendanceParticipants as $member)
                            @php
                                $checked = old('attendance.' . $member->id, $member->attendance?->attended ?? false);
                            @endphp
                            <tr>
                                <td>{{ $member->name }}</td>
                                <td>{{ $member->registration?->team?->name ?? '—' }}</td>
                                <td>{{ $member->email }}</td>
                                <td>
                                    @if ($attendanceEditable)
                                        <input type="hidden" name="attendance[{{ $member->id }}]" value="0">
                                        <label class="choice-item">
                                            <input
                                                type="checkbox"
                                                name="attendance[{{ $member->id }}]"
                                                value="1"
                                                @checked((bool) $checked)
                                            >
                                            <span>Присутствовал</span>
                                        </label>
                                    @else
                                        @if ($member->attendance === null)
                                            <span class="badge badge-muted">Не отмечено</span>
                                        @elseif ($member->attendance->attended)
                                            <span class="badge badge-success">Присутствовал</span>
                                        @else
                                            <span class="badge badge-danger">Отсутствовал</span>
                                        @endif
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($attendanceEditable)
                <div>
                    <button type="submit" class="btn btn-primary">Сохранить отметки присутствия</button>
                </div>
            @endif
        </form>
    @endif
</section>
