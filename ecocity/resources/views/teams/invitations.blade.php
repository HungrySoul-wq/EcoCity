@extends('layouts.app')

@section('title', 'Приглашения в команду «' . $team->name . '» — EcoCity')

@section('content')
@php
    use App\Support\DateTimeHelper;
@endphp
<div class="page-header">
    <div>
        <h1 class="page-title">Приглашения в «{{ $team->name }}»</h1>
        <p class="page-subtitle">Создавайте защищённые одноразовые или многоразовые ссылки для быстрого вступления участников</p>
    </div>
    <a href="{{ route('teams.show', $team) }}" class="btn btn-secondary">← Назад к команде</a>
</div>

@if(session('generated_invite_url'))
    <div class="alert alert-success">
        <strong>Ссылка-приглашение готова (сохраните её сейчас):</strong><br>
        <code style="display:inline-block; margin-top:6px; padding:6px 10px; background:#ffffff; border:1px solid var(--border); border-radius:6px; word-break:break-all;">{{ session('generated_invite_url') }}</code>
    </div>
@endif

<section class="card card-surface" style="margin-bottom:24px;">
    <h2 style="margin-top:0;">Создать новое приглашение</h2>
    <form method="POST" action="{{ route('teams.invitations.store', $team) }}" class="form-row-2" style="align-items:end;">
        @csrf
        <div class="form-group">
            <label for="max_uses">Максимум использований</label>
            <input type="number" id="max_uses" name="max_uses" class="form-control" value="{{ old('max_uses', config('ecocity.invite_max_uses', 5)) }}" min="1" max="50">
        </div>
        <div class="form-group">
            <label for="ttl_hours">Срок действия (часов)</label>
            <input type="number" id="ttl_hours" name="ttl_hours" class="form-control" value="{{ old('ttl_hours', config('ecocity.invite_ttl_hours', 72)) }}" min="1" max="720">
        </div>
        <div>
            <button type="submit" class="btn btn-primary">Сгенерировать ссылку</button>
        </div>
    </form>
</section>

<div class="table-wrap">
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Использования</th>
                <th>Действует до (Asia/Almaty)</th>
                <th>Статус</th>
                <th>Действия</th>
            </tr>
        </thead>
        <tbody>
            @forelse($invitations as $inv)
                <tr>
                    <td>#{{ $inv->id }}</td>
                    <td>{{ $inv->uses_count }} / {{ $inv->max_uses }}</td>
                    <td>{{ DateTimeHelper::format($inv->expires_at) }}</td>
                    <td>
                        <span class="badge {{ $inv->isValid() ? 'badge-success' : 'badge-neutral' }}">
                            {{ $inv->statusLabel() }}
                        </span>
                    </td>
                    <td>
                        @if($inv->isValid())
                            <form method="POST" action="{{ route('teams.invitations.destroy', [$team, $inv]) }}" data-confirm="Отозвать это приглашение?">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-danger btn-sm">Отозвать</button>
                            </form>
                        @else
                            <span class="form-hint">—</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="5">Приглашения ещё не создавались.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
