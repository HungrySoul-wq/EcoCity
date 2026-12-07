@php
    $user = auth()->user();
    $isGuest = $user === null;
    $isAdmin = $user?->isAdmin() ?? false;
@endphp

<ul class="nav-list">
    <li>
        <a
            class="nav-link"
            href="{{ route('home') }}"
            @if (request()->routeIs('home')) aria-current="page" @endif
        >Главная</a>
    </li>
    <li>
        <a
            class="nav-link"
            href="{{ route('about') }}"
            @if (request()->routeIs('about')) aria-current="page" @endif
        >О компании</a>
    </li>
    <li>
        <a
            class="nav-link"
            href="{{ route('events.index') }}"
            @if (request()->routeIs('events.*')) aria-current="page" @endif
        >Мероприятия</a>
    </li>

    @if ($isGuest)
        <li>
            <a
                class="nav-link"
                href="{{ route('volunteer.index') }}"
                @if (request()->routeIs('volunteer.*')) aria-current="page" @endif
            >Как стать волонтёром</a>
        </li>
        <li>
            <a
                class="nav-link"
                href="{{ route('login') }}"
                @if (request()->routeIs('login')) aria-current="page" @endif
            >Вход</a>
        </li>
        <li>
            <a
                class="nav-link"
                href="{{ route('register') }}"
                @if (request()->routeIs('register')) aria-current="page" @endif
            >Регистрация</a>
        </li>
    @elseif ($isAdmin)
        <li>
            <a
                class="nav-link"
                href="{{ route('teams.index') }}"
                @if (request()->routeIs('teams.*')) aria-current="page" @endif
            >Команды</a>
        </li>
        <li>
            <a
                class="nav-link"
                href="{{ route('users.index') }}"
                @if (request()->routeIs('users.*')) aria-current="page" @endif
            >Пользователи</a>
        </li>
        <li>
            <a
                class="nav-link"
                href="{{ route('applications.index') }}"
                @if (request()->routeIs('applications.*')) aria-current="page" @endif
            >
                Заявки волонтёров
                @if (($navPendingApplicationsCount ?? 0) > 0)
                    <span class="nav-badge" aria-label="На рассмотрении: {{ $navPendingApplicationsCount }}">{{ $navPendingApplicationsCount }}</span>
                @endif
            </a>
        </li>
        <li>
            <a
                class="nav-link"
                href="{{ route('reports.index') }}"
                @if (request()->routeIs('reports.*')) aria-current="page" @endif
            >Отчёты</a>
        </li>
        <li>
            <a
                class="nav-link"
                href="{{ route('audit.index') }}"
                @if (request()->routeIs('audit.*')) aria-current="page" @endif
            >Журнал</a>
        </li>
        <li>
            <a
                class="nav-link"
                href="{{ route('notifications.index') }}"
                @if (request()->routeIs('notifications.*')) aria-current="page" @endif
            >
                Уведомления
                @if (($navUnreadNotificationsCount ?? 0) > 0)
                    <span class="nav-badge" aria-label="Непрочитанных: {{ $navUnreadNotificationsCount }}">{{ $navUnreadNotificationsCount }}</span>
                @endif
            </a>
        </li>
        <li>
            <a
                class="nav-link"
                href="{{ route('profile.show') }}"
                @if (request()->routeIs('profile.*')) aria-current="page" @endif
            >Профиль</a>
        </li>
        <li>
            <form method="POST" action="{{ route('logout') }}" class="nav-logout-form">
                @csrf
                <button type="submit" class="nav-logout-btn">Выход</button>
            </form>
        </li>
    @else
        <li>
            <a
                class="nav-link"
                href="{{ route('teams.index') }}"
                @if (request()->routeIs('teams.index', 'teams.create') || (request()->routeIs('teams.*') && ($navUserTeam === null || (int) request()->route('team')?->id !== (int) $navUserTeam?->id))) aria-current="page" @endif
            >Команды</a>
        </li>
        @if ($navUserTeam !== null)
            <li>
                <a
                    class="nav-link"
                    href="{{ route('teams.show', $navUserTeam) }}"
                    @if (request()->routeIs('teams.*') && (int) request()->route('team')?->id === (int) $navUserTeam->id) aria-current="page" @endif
                >Моя команда</a>
            </li>
        @endif
        <li>
            <a
                class="nav-link"
                href="{{ route('notifications.index') }}"
                @if (request()->routeIs('notifications.*')) aria-current="page" @endif
            >
                Уведомления
                @if (($navUnreadNotificationsCount ?? 0) > 0)
                    <span class="nav-badge" aria-label="Непрочитанных: {{ $navUnreadNotificationsCount }}">{{ $navUnreadNotificationsCount }}</span>
                @endif
            </a>
        </li>
        <li>
            <a
                class="nav-link"
                href="{{ route('profile.show') }}"
                @if (request()->routeIs('profile.*')) aria-current="page" @endif
            >Профиль</a>
        </li>
        <li>
            <form method="POST" action="{{ route('logout') }}" class="nav-logout-form">
                @csrf
                <button type="submit" class="nav-logout-btn">Выход</button>
            </form>
        </li>
    @endif
</ul>
