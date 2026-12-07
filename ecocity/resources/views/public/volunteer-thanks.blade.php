@extends('layouts.app')

@section('title', 'Заявка отправлена — EcoCity')

@section('content')
<div class="card" style="max-width:640px; margin:24px auto; text-align:center; padding:32px;">
    <span class="badge badge-success" style="margin-bottom:12px;">Заявка принята</span>
    <h1 style="margin:0 0 12px; font-size:1.65rem;">Спасибо за вашу заявку!</h1>
    @if(session('application_id'))
        <p style="font-weight:700; color:var(--primary-hover);">Номер вашей заявки: №{{ session('application_id') }}</p>
    @endif
    <p style="color:var(--text-muted); margin:0 0 24px;">
        Координатор EcoCity рассмотрит анкету в ближайшее время. После одобрения на вашу электронную почту
        поступит письмо с инструкцией по входу на платформу.
    </p>
    <div style="display:flex; gap:12px; justify-content:center; flex-wrap:wrap;">
        <a href="{{ route('events.index') }}" class="btn btn-primary">Посмотреть мероприятия</a>
        <a href="{{ route('home') }}" class="btn btn-secondary">Вернуться на главную</a>
    </div>
</div>
@endsection
