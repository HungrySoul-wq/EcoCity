@extends('layouts.app')

@section('title', 'Заявка волонтёра №' . $application->id . ' — EcoCity')

@section('content')
@php
    use App\Enums\VolunteerApplicationStatus;
    use App\Support\DateTimeHelper;
    $slotLabels = [
        'weekends' => 'Выходные дни',
        'mornings' => 'Утренние часы в будни',
        'weekdays_evening' => 'Вечернее время в будни',
        'flexible' => 'Гибкий график',
    ];
@endphp
<div class="page-header">
    <div>
        <div style="display:flex; align-items:center; gap:10px; flex-wrap:wrap;">
            <h1 class="page-title">Заявка волонтёра №{{ $application->id }}</h1>
            <span class="badge {{ $application->status->badgeClass() }}">{{ $application->status->label() }}</span>
        </div>
        <p class="page-subtitle">Подана {{ DateTimeHelper::format($application->created_at) }}</p>
    </div>
    <a href="{{ route('applications.index') }}" class="btn btn-secondary">← К списку заявок</a>
</div>

<div class="grid-2" style="align-items:start;">
    <section class="card">
        <h2 style="margin-top:0;">Данные анкеты</h2>
        <ul class="meta-list" style="font-size:0.96rem; color:var(--text);">
            <li><strong>ФИО:</strong> {{ $application->full_name }}</li>
            <li><strong>Email:</strong> {{ $application->email }}</li>
            <li><strong>Телефон:</strong> {{ $application->formatted_phone }}</li>
            <li><strong>Формат участия:</strong> {{ $application->participation_format === 'team' ? "Командный ({$application->team_name})" : 'Индивидуальный' }}</li>
            <li><strong>Направление:</strong> {{ $application->direction->name }}</li>
            <li>
                <strong>Удобное время:</strong>
                {{ $application->availabilities->map(fn ($a) => $slotLabels[$a->time_slot] ?? $a->time_slot)->implode(', ') }}
            </li>
            <li><strong>Комментарий:</strong> {{ $application->comment ?: '—' }}</li>
        </ul>

        @if($application->reviewed_at)
            <hr style="border:none; border-top:1px solid var(--border); margin:16px 0;">
            <p style="margin:0; font-size:0.92rem; color:var(--text-muted);">
                Рассмотрена: {{ DateTimeHelper::format($application->reviewed_at) }}
                ({{ $application->reviewer?->name ?? 'Администратор' }})
            </p>
            @if($application->reject_reason)
                <p style="margin:8px 0 0; color:var(--danger);"><strong>Причина отклонения:</strong> {{ $application->reject_reason }}</p>
            @endif
        @endif
    </section>

    @if($application->status === VolunteerApplicationStatus::Pending)
        <section class="card card-surface">
            <h2 style="margin-top:0;">Решение по заявке</h2>
            <p style="color:var(--text-muted);">При одобрении система создаст учётную запись с временным паролем и отправит письмо заявителю.</p>

            <form method="POST" action="{{ route('applications.approve', $application) }}" style="margin-bottom:20px;">
                @csrf
                <button type="submit" class="btn btn-primary" style="width:100%;">Одобрить заявку и создать аккаунт</button>
            </form>

            <hr style="border:none; border-top:1px solid var(--border); margin:18px 0;">

            <form method="POST" action="{{ route('applications.reject', $application) }}" class="form-grid">
                @csrf
                <div class="form-group">
                    <label for="reject_reason">Причина отклонения *</label>
                    <textarea id="reject_reason" name="reject_reason" class="form-control" required minlength="3" maxlength="1000" placeholder="Укажите причину отклонения заявки">{{ old('reject_reason') }}</textarea>
                </div>
                <button type="submit" class="btn btn-danger">Отклонить заявку</button>
            </form>
        </section>
    @endif
</div>
@endsection
