@extends('layouts.app')

@section('title', 'EcoCity — сделаем наш город чище вместе')
@section('meta_description', 'EcoCity объединяет неравнодушных жителей города. Участвуйте в уборке парков, скверов, берегов водоёмов и озеленении в составе команд.')
@section('canonical', route('home'))
@section('og_tags')
    <meta property="og:title" content="EcoCity — сделаем наш город чище вместе">
    <meta property="og:description" content="Платформа волонтёрских экологических мероприятий EcoCity: команды, субботники и озеленение города.">
    <meta property="og:image" content="{{ asset('assets/images/hero.jpg') }}">
    <meta property="og:url" content="{{ route('home') }}">
@endsection

@section('content')
    <section class="hero-section">
        <div>
            <h1>Сделаем наш город чище вместе</h1>
            <p class="hero-lead">
                EcoCity объединяет неравнодушных жителей, которые хотят видеть свой город чистым и зелёным.
                Присоединяйтесь к субботникам в парках, скверах и на берегах водоёмов в составе команды волонтёров.
            </p>
            <div class="actions-row">
                @guest
                    <a href="{{ route('volunteer.index') }}" class="btn btn-accent">Стать волонтёром</a>
                    <a href="{{ route('events.index') }}" class="btn btn-secondary">Посмотреть мероприятия</a>
                @else
                    @if (auth()->user()->isAdmin())
                        <a href="{{ route('events.index') }}" class="btn btn-accent">Управление мероприятиями</a>
                        <a href="{{ route('applications.index') }}" class="btn btn-secondary">Заявки волонтёров</a>
                    @elseif ($userTeam === null)
                        <a href="{{ route('teams.index') }}" class="btn btn-accent">Найти команду</a>
                        <a href="{{ route('events.index') }}" class="btn btn-secondary">Все мероприятия</a>
                    @elseif ($nearestTeamEvent !== null)
                        <a href="{{ route('events.show', $nearestTeamEvent) }}" class="btn btn-accent">
                            Ближайшее мероприятие команды: {{ $nearestTeamEvent->name }}
                        </a>
                        <a href="{{ route('teams.show', $userTeam) }}" class="btn btn-secondary">Моя команда</a>
                    @else
                        <a href="{{ route('events.index') }}" class="btn btn-accent">Выбрать мероприятие</a>
                        <a href="{{ route('teams.show', $userTeam) }}" class="btn btn-secondary">Моя команда</a>
                    @endif
                @endguest
            </div>
        </div>

        <div>
            <img
                src="{{ asset('assets/images/hero.jpg') }}"
                alt="Волонтёры EcoCity на экологическом субботнике"
                class="hero-image"
                width="1920"
                height="1000"
            >
        </div>
    </section>

    <section class="section-block grid-2">
        <article class="card">
            <h2>Наша миссия и цели</h2>
            <p>
                Мы формируем сообщество жителей, для которых забота о городской природе становится привычкой.
                Участие в экологических инициативах должно быть понятным, безопасным и объединяющим.
            </p>
            <ul>
                <li>Регулярно очищать парки, скверы, улицы и берега водоёмов от мусора.</li>
                <li>Вовлекать жителей всех возрастов в экологические инициативы.</li>
                <li>Увеличивать число зелёных насаждений и ухоженных зон отдыха.</li>
                <li>Развивать культуру раздельного сбора и переработки отходов.</li>
            </ul>
        </article>

        <article class="card">
            <h2>Преимущества участия</h2>
            <ul>
                <li><strong>Реальный результат:</strong> после первого субботника видно, как преображается любимый район.</li>
                <li><strong>Командный дух:</strong> совместная работа с друзьями, коллегами и единомышленниками.</li>
                <li><strong>Гибкий формат:</strong> акции проходят в утренние и дневные часы в разных районах.</li>
                <li><strong>Всё необходимое на месте:</strong> перчатки, мешки, инвентарь и инструктаж по безопасности.</li>
                <li><strong>Подтверждённое участие:</strong> история мероприятий и учёт посещаемости в профиле.</li>
            </ul>
        </article>
    </section>

    <section class="section-block" aria-labelledby="upcoming-events-heading">
        <div class="section-header">
            <div>
                <h2 id="upcoming-events-heading">Предстоящие мероприятия</h2>
                <p>Выберите экологическую акцию и зарегистрируйте свою команду.</p>
            </div>
            <a href="{{ route('events.index') }}" class="btn btn-secondary">Все экологические мероприятия</a>
        </div>

        @if ($upcomingEvents->isEmpty())
            <x-empty-state
                title="Предстоящих мероприятий пока нет"
                message="Новые экологические акции скоро появятся в календаре. Следите за обновлениями или соберите команду заранее."
            />
        @else
            <div class="grid-3">
                @foreach ($upcomingEvents as $event)
                    <x-event-card :event="$event" />
                @endforeach
            </div>
        @endif
    </section>

    <x-stats-block :stats="$publicStats" />

    @guest
        <section class="cta-banner" aria-labelledby="volunteer-cta-heading">
            <div>
                <h2 id="volunteer-cta-heading">Готовы изменить город к лучшему?</h2>
                <p>Подайте предварительную заявку волонтёра или зарегистрируйтесь сразу, чтобы создать команду или присоединиться к участникам.</p>
            </div>
            <div class="actions-row">
                <a href="{{ route('volunteer.index') }}" class="btn btn-accent">Стать волонтёром</a>
                <a href="{{ route('register') }}" class="btn btn-secondary">Регистрация</a>
            </div>
        </section>
    @endguest
@endsection
