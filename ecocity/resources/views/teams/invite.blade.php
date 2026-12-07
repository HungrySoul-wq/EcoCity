@extends('layouts.app')

@section('title', 'Приглашение в команду «' . $team->name . '» | EcoCity')

@section('content')
    <section class="card auth-card" style="max-width: 640px;">
        <h1>Приглашение в команду</h1>
        <h2>{{ $team->name }}</h2>

        @if ($team->description)
            <p class="pre-line">{{ $team->description }}</p>
        @endif

        <dl>
            <dt><strong>Капитан:</strong></dt>
            <dd>{{ $team->activeCaptain?->user?->name ?? '—' }}</dd>
            <dt><strong>Участников сейчас:</strong></dt>
            <dd>{{ $team->active_memberships_count }}</dd>
        </dl>

        <x-validation-errors />

        @guest
            <p>Чтобы принять приглашение, войдите в существующий аккаунт или зарегистрируйтесь.</p>
            <div class="actions-row">
                <a href="{{ route('login') }}" class="btn btn-primary">Войти</a>
                <a href="{{ route('register') }}" class="btn btn-secondary">Зарегистрироваться</a>
            </div>
        @else
            @if ($userActiveMembership !== null)
                <div class="alert alert-warning">
                    Вы уже состоите в команде «{{ $userActiveMembership->team?->name }}». Чтобы вступить в другую команду, сначала покиньте текущую.
                </div>
            @else
                <form method="POST" action="{{ route('invitations.accept', $token) }}">
                    @csrf
                    <button type="submit" class="btn btn-primary">Подтвердить вступление в команду</button>
                </form>
            @endif
        @endguest
    </section>
@endsection
