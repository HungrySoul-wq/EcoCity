@php
    use App\Enums\EventStatus;
    use App\Support\DateTimeHelper;
@endphp

<section class="card section-block">
    <h2>История смены статусов</h2>

    @if ($event->statusHistories->isEmpty())
        <p>Записи отсутствуют.</p>
    @else
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Дата и время</th>
                        <th>Исполнитель</th>
                        <th>Из статуса</th>
                        <th>В статус</th>
                        <th>Комментарий</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($event->statusHistories as $history)
                        <tr>
                            <td>{{ DateTimeHelper::format($history->created_at) }}</td>
                            <td>{{ $history->actor?->name ?? 'Система' }}</td>
                            <td>{{ $history->from_status ? (EventStatus::tryFrom($history->from_status)?->label() ?? $history->from_status) : '—' }}</td>
                            <td>{{ EventStatus::tryFrom($history->to_status)?->label() ?? $history->to_status }}</td>
                            <td>{{ $history->comment ?? '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>
