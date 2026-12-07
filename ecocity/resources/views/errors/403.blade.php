@extends('layouts.app')

@section('title', '403 — Доступ запрещён — EcoCity')

@section('content')
<div class="card" style="max-width:640px; margin:24px auto; text-align:center; padding:32px;">
    <div style="font-size:3rem; font-weight:800; color:var(--primary);">403</div>
    <h1 style="margin:8px 0 12px; font-size:1.5rem;">403 — Доступ запрещён</h1>
    <p style="color:var(--text-muted); margin:0 0 24px;">У вас недостаточно прав для просмотра этой страницы или выполнения данного действия.</p>
    <div style="display:flex; gap:12px; justify-content:center; flex-wrap:wrap;">
        <a href="{{ route('home') }}" class="btn btn-primary">На главную</a>
        <a href="{{ route('events.index') }}" class="btn btn-secondary">К мероприятиям</a>
    </div>
</div>
@endsection
