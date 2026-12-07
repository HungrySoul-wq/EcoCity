@extends('layouts.app')

@section('title', 'Аналитика и отчёты — EcoCity')

@section('content')
@php
    use App\Support\DateTimeHelper;
@endphp
<div class="page-header">
    <div>
        <h1 class="page-title">Отчёты и статистика EcoCity</h1>
        <p class="page-subtitle">Сводная аналитика по направлениям, рейтингу волонтёров и выгрузка по мероприятиям</p>
    </div>
</div>

<form method="GET" action="{{ route('reports.index') }}" class="filter-bar">
    <div class="form-group" style="max-width:200px;">
        <label for="from">Период с</label>
        <input type="date" id="from" name="from" class="form-control" value="{{ $fromInput }}">
    </div>
    <div class="form-group" style="max-width:200px;">
        <label for="to">Период по</label>
        <input type="date" id="to" name="to" class="form-control" value="{{ $toInput }}">
    </div>
    <div style="display:flex; gap:8px;">
        <button type="submit" class="btn btn-primary">Сформировать</button>
        <a href="{{ route('reports.index') }}" class="btn btn-secondary">За всё время</a>
    </div>
</form>

<section class="card" style="margin-bottom:24px;">
    <h2 style="margin-top:0;">Статистика по направлениям (завершённые мероприятия)</h2>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Направление</th>
                    <th>Завершённых акций</th>
                    <th>Уникальных команд</th>
                    <th>Записано участников</th>
                    <th>Фактически присутствовало</th>
                </tr>
            </thead>
            <tbody>
                @foreach($directionStats as $row)
                    <tr>
                        <td><strong>{{ $row->name }}</strong></td>
                        <td>{{ $row->completed_events_count }}</td>
                        <td>{{ $row->unique_teams_count }}</td>
                        <td>{{ $row->registered_participants_count }}</td>
                        <td><strong>{{ $row->attended_participants_count }}</strong></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</section>

<div class="grid-2" style="align-items:start;">
    <section class="card">
        <h2 style="margin-top:0;">Топ-10 самых активных волонтёров</h2>
        @if($topVolunteers->isEmpty())
            <p style="color:var(--text-muted); margin:0;">За выбранный период нет подтверждённых посещений.</p>
        @else
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Волонтёр</th>
                            <th>Мероприятий</th>
                            <th>Часов</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($topVolunteers as $v)
                            <tr>
                                <td>{{ $loop->iteration }}</td>
                                <td>
                                    <strong>{{ $v->name }}</strong>
                                    <div class="form-hint">{{ $v->email }}</div>
                                </td>
                                <td>{{ $v->events_attended }}</td>
                                <td>{{ number_format($v->total_minutes / 60, 1, ',', ' ') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    <section class="card card-surface">
        <h2 style="margin-top:0;">Выгрузка отчёта по мероприятию (CSV)</h2>
        <p style="color:var(--text-muted);">Выберите мероприятие для скачивания ведомости участников и отметок присутствия.</p>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Мероприятие</th>
                        <th>Дата</th>
                        <th>Выгрузка</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($eventsForExport as $ev)
                        <tr>
                            <td><a href="{{ route('events.show', $ev) }}">{{ $ev->title }}</a></td>
                            <td>{{ DateTimeHelper::format($ev->starts_at, 'd.m.Y') }}</td>
                            <td><a href="{{ route('reports.events.csv', $ev) }}" class="btn btn-secondary btn-sm">CSV</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
</div>
@endsection
