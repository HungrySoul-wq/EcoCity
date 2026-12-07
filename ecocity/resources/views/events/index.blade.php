@extends('layouts.app')

@section('title', 'Экологические мероприятия — EcoCity')
@section('meta_description', 'Каталог городских субботников, акций по очистке берегов водоёмов и озеленению с фильтром по направлениям и статусам.')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Мероприятия EcoCity</h1>
        <p class="page-subtitle">Выберите экологическую акцию для участия вашей волонтёрской команды</p>
    </div>
    @if($isAdmin)
        <a href="{{ route('events.create') }}" class="btn btn-primary">+ Создать мероприятие</a>
    @endif
</div>

<form method="GET" action="{{ route('events.index') }}" class="filter-bar">
    <div class="form-group">
        <label for="q">Поиск</label>
        <input type="search" id="q" name="q" class="form-control" value="{{ $search }}" placeholder="Название или адрес...">
    </div>

    <div class="form-group">
        <label for="direction">Направление</label>
        <select id="direction" name="direction" class="form-control">
            <option value="">Все направления</option>
            @foreach($directions as $dir)
                <option value="{{ $dir->slug }}" {{ $directionSlug === $dir->slug ? 'selected' : '' }}>{{ $dir->name }}</option>
            @endforeach
        </select>
    </div>

    <div class="form-group">
        <label for="status">Статус</label>
        <select id="status" name="status" class="form-control">
            <option value="">Все статусы</option>
            @foreach($statuses as $st)
                @if($st->value !== 'draft' || $isAdmin)
                    <option value="{{ $st->value }}" {{ $statusFilter === $st->value ? 'selected' : '' }}>{{ $st->label() }}</option>
                @endif
            @endforeach
        </select>
    </div>

    <div class="form-group">
        <label for="period">Период</label>
        <select id="period" name="period" class="form-control">
            <option value="upcoming" {{ $period === 'upcoming' ? 'selected' : '' }}>Предстоящие</option>
            <option value="past" {{ $period === 'past' ? 'selected' : '' }}>Прошедшие</option>
            <option value="all" {{ $period === 'all' ? 'selected' : '' }}>Все</option>
        </select>
    </div>

    <div class="form-group">
        <label for="sort">Сортировка</label>
        <select id="sort" name="sort" class="form-control">
            <option value="date_asc" {{ $sort === 'date_asc' ? 'selected' : '' }}>Ближайшие сначала</option>
            <option value="date_desc" {{ $sort === 'date_desc' ? 'selected' : '' }}>Поздние сначала</option>
            <option value="seats_desc" {{ $sort === 'seats_desc' ? 'selected' : '' }}>По свободным местам</option>
        </select>
    </div>

    <div style="display:flex; gap:8px;">
        <button type="submit" class="btn btn-primary">Применить</button>
        <a href="{{ route('events.index') }}" class="btn btn-secondary">Сбросить</a>
    </div>
</form>

@if($events->isEmpty())
    <div class="card card-surface">
        <p style="margin:0;">По выбранным параметрам мероприятий не найдено.</p>
    </div>
@else
    <div class="grid-3">
        @foreach($events as $event)
            @include('components.event-card', ['event' => $event])
        @endforeach
    </div>

    @include('components.pagination', ['paginator' => $events])
@endif
@endsection
