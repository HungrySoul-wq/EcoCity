@extends('layouts.app')

@section('title', 'Управление пользователями — EcoCity')

@section('content')
@php
    use App\Support\DateTimeHelper;
@endphp
<div class="page-header">
    <div>
        <h1 class="page-title">Пользователи платформы</h1>
        <p class="page-subtitle">Управление учётными записями, блокировка и экспорт реестра</p>
    </div>
    <a href="{{ route('users.export') }}" class="btn btn-secondary">Экспорт списка в CSV</a>
</div>

<form method="GET" action="{{ route('users.index') }}" class="filter-bar">
    <div class="form-group">
        <label for="q">Поиск (имя, email, телефон)</label>
        <input type="search" id="q" name="q" class="form-control" value="{{ $search }}" placeholder="Введите запрос...">
    </div>
    <div class="form-group">
        <label for="role">Роль</label>
        <select id="role" name="role" class="form-control">
            <option value="">Все роли</option>
            <option value="user" {{ $role === 'user' ? 'selected' : '' }}>Волонтёры</option>
            <option value="admin" {{ $role === 'admin' ? 'selected' : '' }}>Администраторы</option>
        </select>
    </div>
    <div class="form-group">
        <label for="status">Статус</label>
        <select id="status" name="status" class="form-control">
            <option value="">Все</option>
            <option value="active" {{ $status === 'active' ? 'selected' : '' }}>Активные</option>
            <option value="blocked" {{ $status === 'blocked' ? 'selected' : '' }}>Заблокированные</option>
        </select>
    </div>
    <div style="display:flex; gap:8px;">
        <button type="submit" class="btn btn-primary">Найти</button>
        <a href="{{ route('users.index') }}" class="btn btn-secondary">Сбросить</a>
    </div>
</form>

<div class="table-wrap">
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Имя и контакты</th>
                <th>Роль</th>
                <th>Команда</th>
                <th>Статус</th>
                <th>Регистрация</th>
                <th>Действия</th>
            </tr>
        </thead>
        <tbody>
            @foreach($users as $u)
                <tr>
                    <td>{{ $u->id }}</td>
                    <td>
                        <strong>{{ $u->name }}</strong>
                        <div class="form-hint">{{ $u->email }} · {{ $u->formatted_phone }}</div>
                    </td>
                    <td>
                        @if($u->is_admin)
                            <span class="badge badge-info">Администратор</span>
                        @else
                            <span class="badge badge-neutral">Волонтёр</span>
                        @endif
                    </td>
                    <td>{{ $u->activeMembership?->team?->name ?? '—' }}</td>
                    <td>
                        @if($u->isBlocked())
                            <span class="badge badge-danger">Заблокирован</span>
                            <div class="form-hint">{{ $u->block_reason }}</div>
                        @else
                            <span class="badge badge-success">Активен</span>
                        @endif
                    </td>
                    <td>{{ DateTimeHelper::format($u->created_at, 'd.m.Y') }}</td>
                    <td>
                        @if(! $u->is_admin && $u->id !== auth()->id())
                            @if($u->isBlocked())
                                <form method="POST" action="{{ route('users.unblock', $u) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="btn btn-secondary btn-sm">Разблокировать</button>
                                </form>
                            @else
                                <form method="POST" action="{{ route('users.block', $u) }}" style="display:flex; gap:6px; flex-wrap:wrap;" data-confirm="Заблокировать пользователя {{ $u->name }}?">
                                    @csrf
                                    @method('PATCH')
                                    <input type="text" name="block_reason" class="form-control" style="min-height:36px; width:170px;" placeholder="Причина *" required>
                                    <button type="submit" class="btn btn-danger btn-sm">Блок</button>
                                </form>
                            @endif
                        @else
                            <span class="form-hint">—</span>
                        @endif
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>

@include('components.pagination', ['paginator' => $users])
@endsection
