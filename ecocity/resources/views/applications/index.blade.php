@extends('layouts.app')

@section('title', 'Заявки волонтёров — EcoCity')

@section('content')
@php
    use App\Enums\VolunteerApplicationStatus;
    use App\Support\DateTimeHelper;
@endphp
<div class="page-header">
    <div>
        <h1 class="page-title">Заявки на вступление в волонтёры</h1>
        <p class="page-subtitle">Рассмотрение анкет с публичной формы «Стать волонтёром»</p>
    </div>
</div>

<form method="GET" action="{{ route('applications.index') }}" class="filter-bar">
    <div class="form-group" style="max-width:260px;">
        <label for="status">Статус заявки</label>
        <select id="status" name="status" class="form-control">
            <option value="">Все заявки</option>
            @foreach(VolunteerApplicationStatus::cases() as $st)
                <option value="{{ $st->value }}" {{ $status === $st->value ? 'selected' : '' }}>{{ $st->label() }}</option>
            @endforeach
        </select>
    </div>
    <button type="submit" class="btn btn-primary">Показать</button>
</form>

<div class="table-wrap">
    <table>
        <thead>
            <tr>
                <th>№</th>
                <th>Кандидат</th>
                <th>Формат</th>
                <th>Направление</th>
                <th>Дата подачи</th>
                <th>Статус</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
            @forelse($applications as $app)
                <tr>
                    <td>#{{ $app->id }}</td>
                    <td>
                        <strong>{{ $app->full_name }}</strong>
                        <div class="form-hint">{{ $app->email }} · {{ $app->formatted_phone }}</div>
                    </td>
                    <td>
                        {{ $app->participation_format === 'team' ? "Команда ({$app->team_name})" : 'Индивидуально' }}
                    </td>
                    <td>{{ $app->direction->name }}</td>
                    <td>{{ DateTimeHelper::format($app->created_at) }}</td>
                    <td><span class="badge {{ $app->status->badgeClass() }}">{{ $app->status->label() }}</span></td>
                    <td><a href="{{ route('applications.show', $app) }}" class="btn btn-secondary btn-sm">Открыть</a></td>
                </tr>
            @empty
                <tr>
                    <td colspan="7">Заявок с выбранным статусом нет.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

@include('components.pagination', ['paginator' => $applications])
@endsection
