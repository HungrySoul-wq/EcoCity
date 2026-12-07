@extends('layouts.app')

@section('title', 'Журнал аудита — EcoCity')

@section('content')
@php
    use App\Support\DateTimeHelper;
@endphp
<div class="page-header">
    <div>
        <h1 class="page-title">Журнал аудита системы</h1>
        <p class="page-subtitle">Неизменяемая история критически важных операций пользователей, администраторов и планировщика</p>
    </div>
</div>

<form method="GET" action="{{ route('audit.index') }}" class="filter-bar">
    <div class="form-group">
        <label for="action">Действие</label>
        <input type="search" id="action" name="action" class="form-control" value="{{ $action }}" placeholder="Например: event.status_changed">
    </div>
    <div class="form-group">
        <label for="actor">Инициатор</label>
        <input type="search" id="actor" name="actor" class="form-control" value="{{ $actor }}" placeholder="Имя или email...">
    </div>
    <div style="display:flex; gap:8px;">
        <button type="submit" class="btn btn-primary">Фильтровать</button>
        <a href="{{ route('audit.index') }}" class="btn btn-secondary">Сбросить</a>
    </div>
</form>

<div class="table-wrap">
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Дата и время (Asia/Almaty)</th>
                <th>Инициатор</th>
                <th>Событие</th>
                <th>Объект</th>
                <th>IP</th>
            </tr>
        </thead>
        <tbody>
            @forelse($logs as $log)
                <tr>
                    <td>{{ $log->id }}</td>
                    <td>{{ DateTimeHelper::format($log->created_at, 'd.m.Y H:i:s') }}</td>
                    <td>{{ $log->actor_label }}</td>
                    <td><code>{{ $log->action }}</code></td>
                    <td>{{ $log->auditable_type ? "{$log->auditable_type} #{$log->auditable_id}" : '—' }}</td>
                    <td>{{ $log->ip_address ?? '—' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="6">Записей в журнале аудита не найдено.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

@include('components.pagination', ['paginator' => $logs])
@endsection
