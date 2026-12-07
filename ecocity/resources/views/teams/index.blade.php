@extends('layouts.app')

@section('title', 'Волонтёрские команды — EcoCity')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Волонтёрские команды</h1>
        <p class="page-subtitle">Объединяйтесь в команды от {{ config('ecocity.min_team_size', 2) }} до {{ $maxSize }} человек для участия в мероприятиях</p>
    </div>
    @if(! $userTeam)
        <a href="{{ route('teams.create') }}" class="btn btn-primary">+ Создать команду</a>
    @else
        <a href="{{ route('teams.show', $userTeam) }}" class="btn btn-secondary">Моя команда: {{ $userTeam->name }}</a>
    @endif
</div>

<form method="GET" action="{{ route('teams.index') }}" class="filter-bar">
    <div class="form-group">
        <label for="q">Поиск по названию</label>
        <input type="search" id="q" name="q" class="form-control" value="{{ $search }}" placeholder="Введите название команды...">
    </div>
    <div class="form-group" style="flex:0 1 auto;">
        <label class="checkbox-row" style="min-height:44px;">
            <input type="checkbox" name="available" value="1" {{ $onlyOpen ? 'checked' : '' }}>
            <span>Только команды со свободными местами</span>
        </label>
    </div>
    <div style="display:flex; gap:8px;">
        <button type="submit" class="btn btn-primary">Найти</button>
        <a href="{{ route('teams.index') }}" class="btn btn-secondary">Сбросить</a>
    </div>
</form>

@if($teams->isEmpty())
    <div class="card card-surface">
        <p style="margin:0;">По заданным условиям активных команд не найдено.</p>
    </div>
@else
    <div class="grid-3">
        @foreach($teams as $team)
            <article class="card" style="display:flex; flex-direction:column; gap:10px;">
                <div style="display:flex; justify-content:space-between; gap:8px; align-items:flex-start;">
                    <h2 style="margin:0; font-size:1.15rem;">
                        <a href="{{ route('teams.show', $team) }}">{{ $team->name }}</a>
                    </h2>
                    <span class="badge {{ $team->active_memberships_count < $maxSize ? 'badge-success' : 'badge-neutral' }}">
                        {{ $team->active_memberships_count }} / {{ $maxSize }}
                    </span>
                </div>
                <p style="margin:0; color:var(--text-muted); font-size:0.92rem;">
                    {{ \Illuminate\Support\Str::limit($team->description ?: 'Описание команды не заполнено.', 120) }}
                </p>
                <div class="form-hint" style="margin-top:auto;">
                    Капитан: <strong>{{ $team->activeCaptainMembership?->user?->name ?? '—' }}</strong>
                </div>
                <a href="{{ route('teams.show', $team) }}" class="btn btn-secondary btn-sm">Открыть карточку команды</a>
            </article>
        @endforeach
    </div>

    @include('components.pagination', ['paginator' => $teams])
@endif
@endsection
