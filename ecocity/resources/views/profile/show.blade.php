@extends('layouts.app')

@section('title', 'Личный профиль — EcoCity')

@section('content')
@php
    use App\Support\DateTimeHelper;
@endphp
<div class="page-header">
    <div>
        <h1 class="page-title">Личный кабинет</h1>
        <p class="page-subtitle">{{ $user->name }} · {{ $user->email }}</p>
    </div>
    <a href="{{ route('profile.password') }}" class="btn btn-secondary">Сменить пароль</a>
</div>

<div class="grid-2" style="align-items:start;">
    <section class="card">
        <h2 style="margin-top:0;">Личные данные</h2>
        <form method="POST" action="{{ route('profile.update') }}" class="form-grid">
            @csrf
            @method('PUT')

            <div class="form-group">
                <label for="name">Имя и фамилия</label>
                <input type="text" id="name" name="name" class="form-control" value="{{ old('name', $user->name) }}" required maxlength="120">
            </div>

            <div class="form-group">
                <label for="email">Электронная почта (логин)</label>
                <input type="email" id="email" class="form-control" value="{{ $user->email }}" disabled>
                <span class="form-hint">Адрес электронной почты используется как уникальный идентификатор входа и не изменяется.</span>
            </div>

            <div class="form-group">
                <label for="phone">Номер телефона</label>
                <input type="tel" id="phone" name="phone" data-phone-mask class="form-control" value="{{ old('phone', $user->formatted_phone) }}" required>
            </div>

            <button type="submit" class="btn btn-primary">Сохранить изменения</button>
        </form>
    </section>

    <div style="display:grid; gap:20px;">
        <section class="card card-surface">
            <h2 style="margin-top:0;">Моя команда</h2>
            @if($team)
                <p style="margin:0 0 8px; font-size:1.15rem; font-weight:700;">
                    <a href="{{ route('teams.show', $team) }}">{{ $team->name }}</a>
                    @if($activeMembership->is_captain)
                        <span class="badge badge-success">Капитан</span>
                    @else
                        <span class="badge badge-neutral">Участник</span>
                    @endif
                </p>
                <p style="margin:0 0 14px; color:var(--text-muted);">
                    Участников в составе: {{ $team->activeMemberships->count() }} из {{ config('ecocity.max_team_size', 10) }}
                </p>
                <a href="{{ route('teams.show', $team) }}" class="btn btn-primary btn-sm">Перейти в команду</a>
            @else
                <p style="color:var(--text-muted); margin:0 0 14px;">Вы сейчас не состоите ни в одной активной команде.</p>
                <div style="display:flex; gap:10px; flex-wrap:wrap;">
                    <a href="{{ route('teams.create') }}" class="btn btn-primary btn-sm">Создать команду</a>
                    <a href="{{ route('teams.index') }}" class="btn btn-secondary btn-sm">Найти команду</a>
                </div>
            @endif
        </section>

        <section class="card">
            <h2 style="margin-top:0;">Статистика участия</h2>
            <div class="grid-2">
                <div class="stat-card">
                    <div class="stat-value">{{ $attendedCount }}</div>
                    <div class="stat-label">Посещено мероприятий</div>
                </div>
                <div class="stat-card">
                    <div class="stat-value">{{ number_format($attendedMinutes / 60, 1, ',', ' ') }} ч</div>
                    <div class="stat-label">Волонтёрских часов</div>
                </div>
            </div>
        </section>
    </div>
</div>

@if($upcomingRegistrations->isNotEmpty())
    <section class="card" style="margin-top:24px;">
        <h2 style="margin-top:0;">Предстоящие мероприятия команды</h2>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Мероприятие</th>
                        <th>Направление</th>
                        <th>Дата проведения</th>
                        <th>Статус регистрации</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($upcomingRegistrations as $reg)
                        <tr>
                            <td><a href="{{ route('events.show', $reg->event) }}">{{ $reg->event->title }}</a></td>
                            <td>{{ $reg->event->direction->name }}</td>
                            <td>{{ DateTimeHelper::format($reg->event->starts_at) }}</td>
                            <td>
                                <span class="badge {{ $reg->status->badgeClass() }}">
                                    {{ $reg->status->label() }}
                                    @if($reg->queue_position) (#{{ $reg->queue_position }}) @endif
                                </span>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
@endif

<section class="card" style="margin-top:24px;">
    <h2 style="margin-top:0;">История участия в завершённых мероприятиях</h2>
    @if($participations->isEmpty())
        <p style="color:var(--text-muted); margin:0;">У вас пока нет завершённых мероприятий.</p>
    @else
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Мероприятие</th>
                        <th>Команда</th>
                        <th>Дата</th>
                        <th>Присутствие</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($participations as $p)
                        <tr>
                            <td><a href="{{ route('events.show', $p->registration->event) }}">{{ $p->registration->event->title }}</a></td>
                            <td>{{ $p->registration->team->name }}</td>
                            <td>{{ DateTimeHelper::format($p->registration->event->starts_at) }}</td>
                            <td>
                                @if($p->attendance === null)
                                    <span class="badge badge-neutral">Ожидает отметки</span>
                                @elseif($p->attendance->attended)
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
</section>
@endsection
