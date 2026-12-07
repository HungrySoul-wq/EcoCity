@extends('layouts.app')

@section('title', 'Приглашение в команду — EcoCity')

@section('content')
<div class="card" style="max-width:560px; margin:20px auto; text-align:center; padding:28px;">
    @if(! $isValid)
        <span class="badge badge-danger" style="margin-bottom:10px;">Приглашение недействительно</span>
        <h1 style="margin:0 0 10px; font-size:1.5rem;">Ссылка-приглашение неактивна</h1>
        <p style="color:var(--text-muted); margin:0 0 20px;">
            Срок действия приглашения истёк, исчерпан лимит использований или ссылка была отозвана капитаном команды.
        </p>
        <a href="{{ route('teams.index') }}" class="btn btn-primary">К списку команд</a>
    @else
        <span class="badge badge-success" style="margin-bottom:10px;">Приглашение в команду</span>
        <h1 style="margin:0 0 10px; font-size:1.6rem;">Команда «{{ $invitation->team->name }}»</h1>
        @if($invitation->team->description)
            <p style="color:var(--text-muted); margin:0 0 14px;">{{ $invitation->team->description }}</p>
        @endif
        <p style="margin:0 0 20px;">
            Капитан: <strong>{{ $invitation->team->activeCaptainMembership?->user?->name ?? '—' }}</strong>
        </p>

        @guest
            <p style="color:var(--text-muted); margin-bottom:16px;">Войдите или зарегистрируйтесь, чтобы принять приглашение в команду.</p>
            <div style="display:flex; gap:10px; justify-content:center; flex-wrap:wrap;">
                <a href="{{ route('login') }}" class="btn btn-primary">Войти</a>
                <a href="{{ route('register') }}" class="btn btn-secondary">Регистрация</a>
            </div>
        @else
            @if($userTeam && $userTeam->id === $invitation->team_id)
                <p>Вы уже являетесь участником этой команды.</p>
                <a href="{{ route('teams.show', $invitation->team) }}" class="btn btn-primary">Перейти в команду</a>
            @elseif($userTeam)
                <div class="alert alert-warning">
                    Вы уже состоите в команде «{{ $userTeam->name }}». Чтобы принять это приглашение, сначала покиньте текущую команду.
                </div>
                <a href="{{ route('teams.show', $userTeam) }}" class="btn btn-secondary">К моей команде</a>
            @else
                <form method="POST" action="{{ route('invites.accept', $token) }}">
                    @csrf
                    <button type="submit" class="btn btn-primary">Принять приглашение и вступить</button>
                </form>
            @endif
        @endguest
    @endif
</div>
@endsection
