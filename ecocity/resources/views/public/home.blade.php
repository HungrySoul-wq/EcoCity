@extends('layouts.app')

@section('title', 'EcoCity — Экологические волонтёрские мероприятия города')
@section('meta_description', 'Присоединяйтесь к волонтёрскому движению EcoCity: командные субботники, уборка парков и берегов водоёмов, озеленение городских пространств.')

@section('content')
<section class="hero-section">
    <div>
        <span class="hero-eyebrow">Городское экологическое движение</span>
        <h1 class="hero-title">Чистый город начинается с твоей команды</h1>
        <p class="hero-text">
            EcoCity объединяет активных горожан, студентов и волонтёрские команды для проведения субботников,
            очистки берегов водоёмов и озеленения городских территорий.
        </p>
        <div class="hero-actions">
            <a href="{{ route('volunteer.form') }}" class="btn btn-primary">Стать волонтёром</a>
            <a href="{{ route('events.index') }}" class="btn btn-secondary">Ближайшие мероприятия</a>
        </div>
    </div>
    <div>
        <img src="{{ asset('assets/images/hero.jpg') }}" alt="Волонтёры EcoCity на природе" width="800" height="460">
    </div>
</section>

@include('components.stats-block', ['stats' => $stats])

<section style="margin-top:36px;" aria-labelledby="upcoming-events-heading">
    <div class="page-header">
        <div>
            <h2 id="upcoming-events-heading" style="margin:0; font-size:1.5rem;">Ближайшие мероприятия</h2>
            <p class="page-subtitle">Мероприятия с открытой регистрацией волонтёрских команд</p>
        </div>
        <a href="{{ route('events.index') }}" class="btn btn-secondary">Все мероприятия →</a>
    </div>

    @if($upcomingEvents->isEmpty())
        <div class="card card-surface">
            <p style="margin:0;">Сейчас нет мероприятий с открытой регистрацией. Загляните в <a href="{{ route('events.index') }}">архив и календарь</a> или оставьте заявку волонтёра.</p>
        </div>
    @else
        <div class="grid-3">
            @foreach($upcomingEvents as $event)
                @include('components.event-card', ['event' => $event])
            @endforeach
        </div>
    @endif
</section>

<section style="margin-top:40px;" aria-labelledby="directions-heading">
    <h2 id="directions-heading" style="margin:0 0 16px; font-size:1.5rem;">Направления деятельности</h2>
    <div class="grid-2">
        @foreach($directions as $direction)
            <article class="card">
                <h3 style="margin:0 0 8px; color:var(--primary-hover);">{{ $direction->name }}</h3>
                <p style="margin:0 0 14px; color:var(--text-muted);">{{ $direction->description }}</p>
                <a href="{{ route('events.index', ['direction' => $direction->slug]) }}" class="btn btn-secondary btn-sm">Мероприятия направления</a>
            </article>
        @endforeach
    </div>
</section>
@endsection
