@extends('layouts.app')

@section('title', 'О компании — EcoCity')
@section('meta_description', 'Миссия, направления работы и реальные результаты экологического волонтёрского проекта EcoCity.')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">О проекте EcoCity</h1>
        <p class="page-subtitle">Системная платформа организации командных экологических акций в городе</p>
    </div>
    <a href="{{ route('volunteer.form') }}" class="btn btn-primary">Присоединиться к движению</a>
</div>

<div class="grid-2" style="margin-bottom:28px;">
    <section class="card">
        <h2 style="margin-top:0;">Наша миссия и цели</h2>
        <p>
            <strong>EcoCity</strong> создан для того, чтобы сделать участие в городских экологических инициативах
            прозрачным, командным и регулярным. Мы координируем взаимодействие между волонтёрскими объединениями,
            городскими парками и экологическими службами.
        </p>
        <p style="margin-bottom:0;">
            Каждый участник может создать собственную команду или присоединиться к действующей, отслеживать расписание
            акций, фиксировать личный вклад и получать подтверждённую статистику участия.
        </p>
    </section>

    <section class="card card-surface">
        <h2 style="margin-top:0;">Как устроено участие</h2>
        <ol style="margin:0; padding-left:20px; display:grid; gap:10px;">
            <li><strong>Регистрация волонтёра:</strong> подайте анкету на сайте или создайте учётную запись самостоятельно.</li>
            <li><strong>Объединение в команду:</strong> создайте команду (от 2 до 10 человек) или вступите по приглашению капитана.</li>
            <li><strong>Выбор мероприятия:</strong> капитан регистрирует команду на выбранный субботник или акцию озеленения.</li>
            <li><strong>Участие и учёт вклада:</strong> после завершения акции организатор отмечает присутствие участников.</li>
        </ol>
    </section>
</div>

@include('components.stats-block', ['stats' => $stats])

<section style="margin-top:32px;" aria-labelledby="about-directions-heading">
    <h2 id="about-directions-heading" style="margin:0 0 16px;">Направления экологической работы</h2>
    <div class="grid-2">
        @foreach($directions as $direction)
            <article class="card">
                <div style="display:flex; justify-content:space-between; align-items:center; gap:8px; margin-bottom:8px;">
                    <h3 style="margin:0;">{{ $direction->name }}</h3>
                    <span class="badge badge-success">Проведено акций: {{ $direction->completed_events_count }}</span>
                </div>
                <p style="color:var(--text-muted); margin:0 0 14px;">{{ $direction->description }}</p>
                <div style="display:flex; gap:10px; flex-wrap:wrap;">
                    <a href="{{ route('events.index', ['direction' => $direction->slug]) }}" class="btn btn-secondary btn-sm">Смотреть мероприятия</a>
                    <a href="{{ route('volunteer.form', ['direction' => $direction->id]) }}" class="btn btn-primary btn-sm">Подать заявку в направление</a>
                </div>
            </article>
        @endforeach
    </div>
</section>
@endsection
