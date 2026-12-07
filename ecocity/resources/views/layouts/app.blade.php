<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'EcoCity — Платформа волонтёрских экологических мероприятий')</title>
    <meta name="description" content="@yield('meta_description', 'EcoCity — городской экологический волонтёрский проект. Участвуйте в субботниках, очистке парков и берегов водоёмов вместе с командой.')">
    <link rel="canonical" href="@yield('canonical', url()->current())">
    <meta property="og:type" content="@yield('og_type', 'website')">
    <meta property="og:title" content="@yield('og_title', trim($__env->yieldContent('title', 'EcoCity')))">
    <meta property="og:description" content="@yield('og_description', trim($__env->yieldContent('meta_description', 'Городской экологический волонтёрский проект EcoCity')))">
    <meta property="og:url" content="@yield('canonical', url()->current())">
    <meta property="og:image" content="@yield('og_image', asset('assets/images/hero.jpg'))">
    <link rel="stylesheet" href="{{ asset('css/ecocity.css') }}">
    <script src="{{ asset('js/ecocity.js') }}" defer></script>
</head>
<body>
<a href="#main-content" class="skip-link">Перейти к основному содержимому</a>

<header class="site-header">
    <div class="container header-inner">
        <a href="{{ route('home') }}" class="brand-link" aria-label="EcoCity — На главную">
            <img src="{{ asset('assets/logo/ecocity-logo.svg') }}" alt="EcoCity" width="175" height="37">
        </a>

        <nav class="main-nav" aria-label="Основная навигация">
            <a href="{{ route('home') }}" class="nav-link {{ request()->routeIs('home') ? 'active' : '' }}">Главная</a>
            <a href="{{ route('about') }}" class="nav-link {{ request()->routeIs('about') ? 'active' : '' }}">О компании</a>
            <a href="{{ route('events.index') }}" class="nav-link {{ request()->routeIs('events.*') ? 'active' : '' }}">Мероприятия</a>
            <a href="{{ route('volunteer.form') }}" class="nav-link {{ request()->routeIs('volunteer.*') ? 'active' : '' }}">Стать волонтёром</a>

            @auth
                <a href="{{ route('teams.index') }}" class="nav-link {{ request()->routeIs('teams.*') ? 'active' : '' }}">Команды</a>
                @php
                    $unreadCount = auth()->user()->notificationsList()->whereNull('read_at')->count();
                @endphp
                <a href="{{ route('notifications.index') }}" class="nav-link {{ request()->routeIs('notifications.*') ? 'active' : '' }}">
                    Уведомления
                    @if($unreadCount > 0)
                        <span class="nav-badge" aria-label="Непрочитанных уведомлений: {{ $unreadCount }}">{{ $unreadCount }}</span>
                    @endif
                </a>
                <a href="{{ route('profile.show') }}" class="nav-link {{ request()->routeIs('profile.*') ? 'active' : '' }}">Профиль</a>
                <form method="POST" action="{{ route('logout') }}" style="display:inline;">
                    @csrf
                    <button type="submit" class="btn btn-secondary btn-sm">Выйти</button>
                </form>
            @else
                <a href="{{ route('login') }}" class="btn btn-secondary btn-sm">Войти</a>
                <a href="{{ route('register') }}" class="btn btn-primary btn-sm">Регистрация</a>
            @endauth
        </nav>
    </div>

    @auth
        @if(auth()->user()->is_admin)
            <div class="admin-bar">
                <div class="container admin-bar-inner">
                    <span class="admin-bar-label">Администрирование:</span>
                    <a href="{{ route('events.create') }}" class="{{ request()->routeIs('events.create') ? 'active' : '' }}">+ Мероприятие</a>
                    <a href="{{ route('applications.index') }}" class="{{ request()->routeIs('applications.*') ? 'active' : '' }}">Заявки волонтёров</a>
                    <a href="{{ route('users.index') }}" class="{{ request()->routeIs('users.*') ? 'active' : '' }}">Пользователи</a>
                    <a href="{{ route('reports.index') }}" class="{{ request()->routeIs('reports.*') ? 'active' : '' }}">Отчёты</a>
                    <a href="{{ route('audit.index') }}" class="{{ request()->routeIs('audit.*') ? 'active' : '' }}">Журнал аудита</a>
                </div>
            </div>
        @endif
    @endauth
</header>

<main id="main-content" class="site-main">
    <div class="container">
        @include('components.flash-messages')
        @yield('content')
    </div>
</main>

<footer class="site-footer">
    <div class="container footer-grid">
        <div>
            <h2 class="footer-title">EcoCity — Экологическое волонтёрство</h2>
            <p style="margin:0;">Объединяем жителей города и волонтёрские команды для системной заботы о парках, водоёмах и городских улицах.</p>
        </div>
        <div>
            <h2 class="footer-title">Разделы сайта</h2>
            <ul class="footer-links">
                <li><a href="{{ route('home') }}">Главная страница</a></li>
                <li><a href="{{ route('about') }}">О компании и направлениях</a></li>
                <li><a href="{{ route('events.index') }}">Мероприятия</a></li>
                <li><a href="{{ route('volunteer.form') }}">Как стать волонтёром</a></li>
            </ul>
        </div>
        <div>
            <h2 class="footer-title">Контакты</h2>
            <ul class="footer-links">
                <li>г. Астана, пр. Республики, 45</li>
                <li>Телефон: +7 (7172) 55-44-33</li>
                <li>Email: info@ecocity.wsk</li>
            </ul>
        </div>
    </div>
</footer>
</body>
</html>
