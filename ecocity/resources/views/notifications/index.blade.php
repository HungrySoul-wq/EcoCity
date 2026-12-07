@extends('layouts.app')

@section('title', 'Уведомления — EcoCity')

@section('content')
@php
    use App\Support\DateTimeHelper;
@endphp
<div class="page-header">
    <div>
        <h1 class="page-title">Уведомления</h1>
        <p class="page-subtitle">События вашей команды, заявки и изменения статусов мероприятий</p>
    </div>
    <form method="POST" action="{{ route('notifications.read-all') }}">
        @csrf
        <button type="submit" class="btn btn-secondary btn-sm">Отметить все прочитанными</button>
    </form>
</div>

@if($notifications->isEmpty())
    <div class="card card-surface">
        <p style="margin:0;">У вас пока нет уведомлений.</p>
    </div>
@else
    <div style="display:grid; gap:12px;">
        @foreach($notifications as $notification)
            <article class="card {{ $notification->read_at === null ? 'card-surface' : '' }}" style="display:flex; justify-content:space-between; gap:16px; align-items:flex-start; flex-wrap:wrap;">
                <div>
                    <div style="display:flex; align-items:center; gap:8px; margin-bottom:4px;">
                        @if($notification->read_at === null)
                            <span class="badge badge-success">Новое</span>
                        @endif
                        <strong>{{ $notification->title }}</strong>
                        <span class="form-hint">{{ DateTimeHelper::format($notification->created_at) }}</span>
                    </div>
                    <p style="margin:0 0 8px; color:var(--text-muted);">{{ $notification->body }}</p>
                    @if($notification->url)
                        <a href="{{ $notification->url }}" style="font-size:0.9rem; font-weight:600;">Перейти к разделу →</a>
                    @endif
                </div>
                @if($notification->read_at === null)
                    <form method="POST" action="{{ route('notifications.read', $notification) }}">
                        @csrf
                        <button type="submit" class="btn btn-secondary btn-sm">Прочитано</button>
                    </form>
                @endif
            </article>
        @endforeach
    </div>

    @include('components.pagination', ['paginator' => $notifications])
@endif
@endsection
