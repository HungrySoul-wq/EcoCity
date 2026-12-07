<header class="site-header">
    <div class="container header-inner">
        <a class="brand-link" href="{{ route('home') }}">
            <img
                src="{{ asset('assets/logo/ecocity-emblem.svg') }}"
                alt="Логотип EcoCity"
                class="brand-logo"
                width="36"
                height="36"
            >
            <span>EcoCity</span>
        </a>

        <nav class="desktop-nav" aria-label="Основная навигация">
            <x-navigation />
        </nav>

        <details class="mobile-nav">
            <summary aria-label="Открыть меню навигации">Меню</summary>
            <nav class="mobile-nav-panel" aria-label="Мобильная навигация">
                <x-navigation />
            </nav>
        </details>
    </div>
</header>
