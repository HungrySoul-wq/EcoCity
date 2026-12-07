@extends('layouts.app')

@section('title', $team->name . ' — Команда EcoCity')

@section('content')
@php
    use App\Support\DateTimeHelper;
    $maxSize = (int) config('ecocity.max_team_size', 10);
    $memberCount = $team->activeMemberships->count();
@endphp

@if($team->isDisbanded())
    <div class="alert alert-warning">
        <strong>Команда расформирована</strong> ({{ DateTimeHelper::format($team->disbanded_at) }}).
        @if($team->disband_reason) Причина: {{ $team->disband_reason }} @endif
    </div>
@endif

<div class="page-header">
    <div>
        <div style="display:flex; align-items:center; gap:10px; flex-wrap:wrap;">
            <h1 class="page-title">{{ $team->name }}</h1>
            @if(! $team->isDisbanded())
                <span class="badge badge-success">{{ $memberCount }} / {{ $maxSize }} участников</span>
            @else
                <span class="badge badge-danger">Расформирована</span>
            @endif
        </div>
        @if($team->description)
            <p class="page-subtitle">{{ $team->description }}</p>
        @endif
    </div>

    @if(! $team->isDisbanded())
        <div style="display:flex; gap:8px; flex-wrap:wrap;">
            @if($isCaptain)
                <a href="{{ route('teams.edit', $team) }}" class="btn btn-secondary btn-sm">Редактировать</a>
                <a href="{{ route('teams.join-requests.index', $team) }}" class="btn btn-secondary btn-sm">
                    Заявки на вступление
                    @if($pendingRequestsCount > 0)
                        <span class="nav-badge">{{ $pendingRequestsCount }}</span>
                    @endif
                </a>
                <a href="{{ route('teams.invitations.index', $team) }}" class="btn btn-primary btn-sm">Приглашения</a>
            @endif

            @if($isMember)
                <form method="POST" action="{{ route('teams.leave', $team) }}" data-confirm="Вы уверены, что хотите покинуть команду?">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-danger btn-sm">Покинуть команду</button>
                </form>
            @endif
        </div>
    @endif
</div>

<div class="grid-2" style="align-items:start;">
    <section class="card">
        <h2 style="margin-top:0;">Состав команды</h2>
        @if($team->activeMemberships->isEmpty())
            <p style="color:var(--text-muted); margin:0;">В команде нет активных участников.</p>
        @else
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Участник</th>
                            <th>Роль</th>
                            <th>В команде с</th>
                            @if($isCaptain)
                                <th>Действия</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($team->activeMemberships as $m)
                            <tr>
                                <td>
                                    <strong>{{ $m->user->name }}</strong>
                                    @if($isMember)
                                        <div class="form-hint">{{ $m->user->formatted_phone }}</div>
                                    @endif
                                </td>
                                <td>
                                    @if($m->is_captain)
                                        <span class="badge badge-success">Капитан</span>
                                    @else
                                        <span class="badge badge-neutral">Участник</span>
                                    @endif
                                </td>
                                <td>{{ DateTimeHelper::format($m->joined_at, 'd.m.Y') }}</td>
                                @if($isCaptain)
                                    <td>
                                        @if(! $m->is_captain)
                                            <form method="POST" action="{{ route('teams.members.remove', [$team, $m->user]) }}" data-confirm="Исключить участника {{ $m->user->name }} из команды?">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-danger btn-sm">Исключить</button>
                                            </form>
                                        @else
                                            <span class="form-hint">—</span>
                                        @endif
                                    </td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        @if($isCaptain && $memberCount > 1 && ! $team->isDisbanded())
            <hr style="border:none; border-top:1px solid var(--border); margin:18px 0;">
            <form method="POST" action="{{ route('teams.captain.transfer', $team) }}" class="form-grid" data-confirm="Передать права капитана выбранному участнику?">
                @csrf
                @method('PATCH')
                <div class="form-group">
                    <label for="new_captain_id">Передача прав капитана</label>
                    <div style="display:flex; gap:8px; flex-wrap:wrap;">
                        <select id="new_captain_id" name="new_captain_id" class="form-control" style="flex:1 1 200px;" required>
                            <option value="">— Выберите участника —</option>
                            @foreach($team->activeMemberships->where('is_captain', false) as $m)
                                <option value="{{ $m->user_id }}">{{ $m->user->name }}</option>
                            @endforeach
                        </select>
                        <button type="submit" class="btn btn-secondary">Передать права</button>
                    </div>
                </div>
            </form>
        @endif

        @if(! $team->isDisbanded() && ($isCaptain || auth()->user()?->is_admin))
            <hr style="border:none; border-top:1px solid var(--border); margin:18px 0;">
            <form method="POST" action="{{ route('teams.disband', $team) }}" class="form-grid" data-confirm="Расформировать команду «{{ $team->name }}»? Все активные регистрации на мероприятия будут отменены.">
                @csrf
                @method('PATCH')
                <div class="form-group">
                    <label for="disband_reason">Расформирование команды</label>
                    <div style="display:flex; gap:8px; flex-wrap:wrap;">
                        <input type="text" id="disband_reason" name="disband_reason" class="form-control" style="flex:1 1 200px;" placeholder="Причина расформирования (необязательно)">
                        <button type="submit" class="btn btn-danger">Расформировать</button>
                    </div>
                </div>
            </form>
        @endif
    </section>

    <div style="display:grid; gap:20px;">
        @if(! $team->isDisbanded() && ! $isMember && auth()->user() && ! auth()->user()->activeMembership()->exists())
            <section class="card card-surface">
                <h2 style="margin-top:0;">Вступление в команду</h2>
                @if($pendingRequest)
                    <p style="margin:0 0 12px;">Ваша заявка на вступление находится на рассмотрении капитана.</p>
                    <form method="POST" action="{{ route('teams.join-requests.destroy', $team) }}">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-secondary btn-sm">Отозвать заявку</button>
                    </form>
                @elseif($memberCount < $maxSize)
                    <form method="POST" action="{{ route('teams.join-requests.store', $team) }}" class="form-grid">
                        @csrf
                        <div class="form-group">
                            <label for="comment">Сопроводительный комментарий капитану</label>
                            <textarea id="comment" name="comment" class="form-control" maxlength="500" placeholder="Расскажите о себе и готовности участвовать в акциях">{{ old('comment') }}</textarea>
                        </div>
                        <button type="submit" class="btn btn-primary">Подать заявку на вступление</button>
                    </form>
                @else
                    <p style="margin:0; color:var(--text-muted);">В команде достигнуто максимальное количество участников ({{ $maxSize }}).</p>
                @endif
            </section>
        @endif

        <section class="card">
            <h2 style="margin-top:0;">Активные регистрации на мероприятия</h2>
            @if($activeRegistrations->isEmpty())
                <p style="color:var(--text-muted); margin:0;">Команда сейчас не зарегистрирована на предстоящие мероприятия.</p>
            @else
                <ul style="margin:0; padding-left:18px; display:grid; gap:8px;">
                    @foreach($activeRegistrations as $reg)
                        <li>
                            <a href="{{ route('events.show', $reg->event) }}">{{ $reg->event->title }}</a>
                            ({{ DateTimeHelper::format($reg->event->starts_at) }}) —
                            <span class="badge {{ $reg->status->badgeClass() }}">{{ $reg->status->label() }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        <section class="card">
            <h2 style="margin-top:0;">Завершённые мероприятия ({{ $completedRegistrations->count() }})</h2>
            @if($completedRegistrations->isEmpty())
                <p style="color:var(--text-muted); margin:0;">Завершённых мероприятий пока нет.</p>
            @else
                <ul style="margin:0; padding-left:18px; display:grid; gap:8px;">
                    @foreach($completedRegistrations as $reg)
                        <li>
                            <a href="{{ route('events.show', $reg->event) }}">{{ $reg->event->title }}</a>
                            <span class="form-hint">({{ DateTimeHelper::format($reg->event->starts_at, 'd.m.Y') }})</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>
</div>
@endsection
