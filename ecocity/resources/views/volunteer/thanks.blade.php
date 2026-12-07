@extends('layouts.app')

@section('title', 'Заявка отправлена | EcoCity')

@section('content')
    <section class="card auth-card">
        <h1>Заявка принята</h1>
        @if ($applicationId !== null)
            <p>Ваша предварительная заявка волонтёра зарегистрирована под номером <strong>№{{ $applicationId }}</strong>.</p>
        @else
            <p>Ваша предварительная заявка волонтёра принята к рассмотрению.</p>
        @endif
        <p>После рассмотрения заявки администратором на вашу электронную почту придёт уведомление с дальнейшими инструкциями.</p>
        <div class="actions-row">
            <a href="{{ route('events.index') }}" class="btn btn-primary">Посмотреть мероприятия</a>
            <a href="{{ route('home') }}" class="btn btn-secondary">На главную</a>
        </div>
    </section>
@endsection
