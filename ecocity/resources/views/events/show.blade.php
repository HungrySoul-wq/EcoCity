@extends('layouts.app')

@section('title', $event->title . ' — EcoCity')
@section('meta_description', \Illuminate\Support\Str::limit(strip_tags($event->description), 160))
@section('og_image', $event->fullImageUrl())

@section('content')
@php
    use App\Enums\EventStatus;
    use App\Enums\RegistrationStatus;
    use App\Support\DateTimeHelper;
    $occupied = $event->occupiedSeats();
    $available = max(0, $event->max_participants - $occupied);
@endphp

<div class="page-header">
    <div>
        <div style="display:flex; gap:8px; flex-wrap:wrap; align-items:center; margin-bottom:8px;">
            <span class="badge badge-neutral">{{ $event->direction->name }}</span>
            <span class="badge {{ $event->status->badgeClass() }}">{{ $event->status->label() }}</span>
        </div>
        <h1 class="page-title">{{ $event->title }}</h1>
    </div>

    @if($isAdmin)
        <div style="display:flex; gap:8px; flex-wrap:wrap;">
            @can('update', $event)
                <a href="{{ route('events.edit', $event) }}" class="btn btn-secondary btn-sm">Редактировать</a>
            @endcan
            @can('delete', $event)
                <form method="POST" action="{{ route('events.destroy', $event) }}" data-confirm="Удалить черновик мероприятия безвозвратно?">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-danger btn-sm">Удалить черновик</button>
                </form>
            @endcan
            <a href="{{ route('reports.events.csv', $event) }}" class="btn btn-secondary btn-sm">Экспорт CSV</a>
        </div>
    @endif
</div>

@if($event->status === EventStatus::Cancelled && $event->cancel_reason)
    <div class="alert alert-danger">
        <strong>Мероприятие отменено.</strong> Причина: {{ $event->cancel_reason }}
    </div>
@endif

<div class="grid-2" style="align-items:start; margin-bottom:24px;">
    <div class="card" style="padding:0; overflow:hidden;">
        <img src="{{ $event->fullImageUrl() }}" alt="{{ $event->title }}" style="width:100%; aspect-ratio:16/9; object-fit:cover;">
        <div style="padding:20px;">
            <h2 style="margin-top:0;">О мероприятии</h2>
            <p style="white-space:pre-line; margin:0;">{{ $event->description }}</p>
        </div>
    </div>

    <div style="display:grid; gap:20px;">
        <section class="card card-surface">
            <h2 style="margin-top:0;">Детали проведения</h2>
            <ul class="meta-list" style="font-size:0.96rem; color:var(--text);">
                <li><strong>Начало:</strong> {{ DateTimeHelper::format($event->starts_at) }} (Asia/Almaty)</li>
                <li><strong>Окончание:</strong> {{ DateTimeHelper::format($event->ends_at) }} (Asia/Almaty)</li>
                <li><strong>Место проведения:</strong> {{ $event->location }}</li>
                <li><strong>Период регистрации:</strong> {{ DateTimeHelper::format($event->registration_starts_at) }} — {{ DateTimeHelper::format($event->registration_ends_at) }}</li>
                <li><strong>Занято мест:</strong> {{ $occupied }} из {{ $event->max_participants }} (свободно: <strong>{{ $available }}</strong>)</li>
            </ul>
        </section>

        {{-- Team Registration Box for Captain --}}
        @auth
            <section class="card">
                <h2 style="margin-top:0;">Участие команды</h2>
                @if(! $userTeam)
                    <p style="color:var(--text-muted); margin:0 0 12px;">Регистрировать на мероприятие можно только сформированную волонтёрскую команду.</p>
                    <a href="{{ route('teams.index') }}" class="btn btn-secondary btn-sm">Перейти к командам</a>
                @elseif($teamRegistration)
                    <p style="margin:0 0 12px;">
                        Ваша команда <strong>«{{ $userTeam->name }}»</strong> зарегистрирована:
                        <span class="badge {{ $teamRegistration->status->badgeClass() }}">
                            {{ $teamRegistration->status->label() }}
                            @if($teamRegistration->queue_position) (позиция #{{ $teamRegistration->queue_position }}) @endif
                        </span>
                    </p>
                    @if($isCaptain && in_array($event->status, [EventStatus::RegistrationOpen, EventStatus::RegistrationClosed], true))
                        <form method="POST" action="{{ route('events.registrations.destroy', $event) }}" data-confirm="Отменить регистрацию команды «{{ $userTeam->name }}» на это мероприятие?">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-danger btn-sm">Отменить регистрацию команды</button>
                        </form>
                    @endif
                @elseif(! $isCaptain)
                    <p style="color:var(--text-muted); margin:0;">Подать заявку на участие команды «{{ $userTeam->name }}» может только её капитан.</p>
                @elseif($event->status !== EventStatus::RegistrationOpen)
                    <p style="color:var(--text-muted); margin:0;">Регистрация на мероприятие сейчас закрыта.</p>
                @else
                    @php
                        $teamSize = $userTeam->activeMemberships()->count();
                        $minSize = (int) config('ecocity.min_team_size', 2);
                    @endphp
                    @if($teamSize < $minSize)
                        <p class="form-error">В вашей команде {{ $teamSize }} чел. Для регистрации требуется минимум {{ $minSize }} участника.</p>
                    @elseif($teamSize <= $available)
                        <p style="margin:0 0 12px;">Состав вашей команды: <strong>{{ $teamSize }} чел.</strong> (мест достаточно).</p>
                        <form method="POST" action="{{ route('events.registrations.store', $event) }}">
                            @csrf
                            <button type="submit" class="btn btn-primary">Зарегистрировать команду «{{ $userTeam->name }}»</button>
                        </form>
                    @else
                        <p style="margin:0 0 12px; color:var(--warning);">
                            Свободных мест ({{ $available }}) меньше состава вашей команды ({{ $teamSize }} чел.).
                            Вы можете встать в лист ожидания — при освобождении мест команда будет переведена автоматически.
                        </p>
                        <form method="POST" action="{{ route('events.registrations.store', $event) }}">
                            @csrf
                            <input type="hidden" name="join_waitlist" value="1">
                            <button type="submit" class="btn btn-secondary">Встать в лист ожидания</button>
                        </form>
                    @endif
                @endif
            </section>
        @endauth

        {{-- Admin Status Management --}}
        @if($isAdmin && count($event->status->allowedTransitions()) > 0)
            <section class="card card-surface">
                <h2 style="margin-top:0;">Управление статусом мероприятия</h2>
                <form method="POST" action="{{ route('events.status', $event) }}" class="form-grid">
                    @csrf
                    @method('PATCH')
                    <div class="form-group">
                        <label for="status">Перевести в статус</label>
                        <select id="status" name="status" class="form-control" required>
                            @foreach($event->status->allowedTransitions() as $nextStatus)
                                <option value="{{ $nextStatus->value }}">{{ $nextStatus->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="cancel_reason">Причина отмены (обязательна при выборе статуса «Отменено»)</label>
                        <input type="text" id="cancel_reason" name="cancel_reason" class="form-control" maxlength="1000" placeholder="Укажите причину при отмене">
                    </div>
                    <button type="submit" class="btn btn-primary">Изменить статус</button>
                </form>
            </section>
        @endif
    </div>
</div>

{{-- Confirmed Teams & Attendance --}}
<section class="card" style="margin-bottom:24px;">
    <h2 style="margin-top:0;">Зарегистрированные команды ({{ $event->confirmedRegistrations->count() }})</h2>
    @if($event->confirmedRegistrations->isEmpty())
        <p style="color:var(--text-muted); margin:0;">Подтверждённых команд пока нет.</p>
    @else
        @if($isAdmin && $event->canEditAttendance())
            <form method="POST" action="{{ route('events.attendance.store', $event) }}">
                @csrf
                @method('PUT')
        @endif

        <div style="display:grid; gap:16px;">
            @foreach($event->confirmedRegistrations as $reg)
                <div class="card card-surface">
                    <div style="display:flex; justify-content:space-between; align-items:center; gap:12px; flex-wrap:wrap; margin-bottom:10px;">
                        <div>
                            <strong><a href="{{ route('teams.show', $reg->team) }}">{{ $reg->team->name }}</a></strong>
                            <span class="badge badge-success">{{ $reg->people_count }} чел.</span>
                        </div>
                        @if($isAdmin && in_array($event->status, [EventStatus::RegistrationOpen, EventStatus::RegistrationClosed], true))
                            <form method="POST" action="{{ route('events.registrations.exclude', [$event, $reg]) }}" style="display:flex; gap:6px; flex-wrap:wrap;" data-confirm="Исключить команду «{{ $reg->team->name }}» из мероприятия?">
                                @csrf
                                @method('DELETE')
                                <input type="text" name="exclude_reason" class="form-control" style="min-height:36px; width:220px;" placeholder="Причина исключения *" required>
                                <button type="submit" class="btn btn-danger btn-sm">Исключить команду</button>
                            </form>
                        @endif
                    </div>

                    @if(($isAdmin || ($userTeam && $userTeam->id === $reg->team_id)) && $reg->members->isNotEmpty())
                        <div class="table-wrap">
                            <table>
                                <thead>
                                    <tr>
                                        <th>Участник (снимок состава)</th>
                                        @if($isAdmin)
                                            <th>Контакты</th>
                                        @endif
                                        <th>Присутствие</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($reg->members as $member)
                                        <tr>
                                            <td>{{ $member->name }}</td>
                                            @if($isAdmin)
                                                <td>{{ $member->email }} · {{ $member->formatted_phone }}</td>
                                            @endif
                                            <td>
                                                @if($isAdmin && $event->canEditAttendance())
                                                    <label class="checkbox-row">
                                                        <input type="checkbox" name="attended[]" value="{{ $member->id }}" {{ $member->attendance?->attended ? 'checked' : '' }}>
                                                        <span>Присутствовал</span>
                                                    </label>
                                                @elseif($member->attendance === null)
                                                    <span class="badge badge-neutral">Не отмечено</span>
                                                @elseif($member->attendance->attended)
                                                    <span class="badge badge-success">Присутствовал</span>
                                                @else
                                                    <span class="badge badge-danger">Отсутствовал</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            @endforeach
        </div>

        @if($isAdmin && $event->canEditAttendance())
                <div style="margin-top:16px;">
                    <button type="submit" class="btn btn-primary">Сохранить отметки присутствия</button>
                </div>
            </form>
        @endif
    @endif
</section>

{{-- Waitlist --}}
@if($event->waitlistRegistrations->isNotEmpty())
    <section class="card" style="margin-bottom:24px;">
        <h2 style="margin-top:0;">Лист ожидания (FIFO)</h2>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Позиция</th>
                        <th>Команда</th>
                        <th>Участников</th>
                        <th>Дата постановки</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($event->waitlistRegistrations as $w)
                        <tr>
                            <td>#{{ $w->queue_position ?? $loop->iteration }}</td>
                            <td><a href="{{ route('teams.show', $w->team) }}">{{ $w->team->name }}</a></td>
                            <td>{{ $w->people_count }}</td>
                            <td>{{ DateTimeHelper::format($w->waitlisted_at) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
@endif

{{-- Admin Status History --}}
@if($isAdmin && $event->statusHistories->isNotEmpty())
    <section class="card">
        <h2 style="margin-top:0;">История смены статусов</h2>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Время (Asia/Almaty)</th>
                        <th>Переход</th>
                        <th>Инициатор</th>
                        <th>Комментарий</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($event->statusHistories as $h)
                        <tr>
                            <td>{{ DateTimeHelper::format($h->created_at) }}</td>
                            <td>{{ $h->from_status ?? '—' }} → <strong>{{ $h->to_status }}</strong></td>
                            <td>{{ $h->actor?->name ?? 'Система' }}</td>
                            <td>{{ $h->comment ?: '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
@endif
@endsection
