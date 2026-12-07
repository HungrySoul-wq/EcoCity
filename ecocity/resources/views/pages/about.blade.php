@extends('layouts.app')

@section('title', 'О компании EcoCity')
@section('meta_description', 'Миссия, принципы и направления экологической деятельности EcoCity: уборка парков, берегов водоёмов, улиц и озеленение города.')
@section('canonical', route('about'))
@section('og_tags')
    <meta property="og:title" content="О компании EcoCity">
    <meta property="og:description" content="Узнайте о миссии EcoCity, направлениях экологической деятельности и значимости волонтёрского движения.">
    <meta property="og:image" content="{{ asset('assets/images/about-team.jpg') }}">
    <meta property="og:url" content="{{ route('about') }}">
@endsection

@section('content')
    <section class="section-block grid-2">
        <div class="card">
            <h1>О компании EcoCity</h1>
            <p>
                EcoCity — компания, организующая экологические мероприятия по уборке городских территорий, парков,
                скверов и берегов водоёмов. Мы привлекаем волонтёров, развиваем экологические инициативы и помогаем
                неравнодушным жителям объединяться в команды.
            </p>
            <p>
                Мы сотрудничаем с городскими службами, учебными заведениями и активными жителями: согласуем
                площадки, обеспечиваем участников инвентарём и организуем вывоз собранного мусора на переработку.
            </p>
            <h2>Миссия и принципы</h2>
            <ul>
                <li><strong>Открытость:</strong> присоединиться к движению может каждый, кто разделяет заботу о городе.</li>
                <li><strong>Безопасность:</strong> каждое мероприятие начинается с инструктажа и выдачи защитного инвентаря.</li>
                <li><strong>Ответственность:</strong> собранные отходы по возможности направляются на переработку.</li>
                <li><strong>Командность:</strong> участие в командах делает работу слаженной и результативной.</li>
            </ul>
        </div>

        <div class="card">
            <img
                src="{{ asset('assets/images/about-team.jpg') }}"
                alt="Команда волонтёров EcoCity после завершения акции"
                class="hero-image"
                width="1200"
                height="800"
            >
            <h2 style="margin-top: 1.25rem;">Значимость волонтёрского движения</h2>
            <p>
                Волонтёры — основа EcoCity. Городские службы не всегда успевают поддерживать порядок на каждом участке,
                а вовлечение жителей позволяет быстро решать локальные экологические задачи и формировать бережное
                отношение к общественным пространствам.
            </p>
        </div>
    </section>

    <section class="section-block" aria-labelledby="directions-heading">
        <div class="section-header">
            <div>
                <h2 id="directions-heading">Направления экологической деятельности</h2>
                <p>Выберите интересующее направление, чтобы перейти к опубликованным мероприятиям.</p>
            </div>
        </div>

        <div class="grid-2">
            @foreach ($directions as $direction)
                <article class="card">
                    <div class="actions-row" style="justify-content: space-between;">
                        <h3>{{ $direction->name }}</h3>
                        <span class="badge badge-info">Мероприятий: {{ $direction->published_events_count }}</span>
                    </div>
                    @if ($direction->description)
                        <p>{{ $direction->description }}</p>
                    @endif
                    <a
                        href="{{ route('events.index', ['direction_id' => $direction->id]) }}"
                        class="btn btn-secondary btn-sm"
                    >
                        Смотреть мероприятия направления
                    </a>
                </article>
            @endforeach
        </div>
    </section>

    <x-stats-block :stats="$publicStats" />
@endsection
