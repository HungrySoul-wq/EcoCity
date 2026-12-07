<footer class="site-footer">
    <div class="container">
        <div class="footer-grid">
            <div>
                <h2 class="footer-heading">EcoCity</h2>
                <p>Чистый город начинается с вас. Волонтёрские экологические акции, субботники и озеленение городских пространств.</p>
                <p>ул. Кенесары, д. 40, офис 12, г. Астана<br>Пн–Пт, 09:00–18:00</p>
            </div>

            <div>
                <h2 class="footer-heading">Разделы сайта</h2>
                <ul class="footer-list">
                    <li><a href="{{ route('home') }}">Главная</a></li>
                    <li><a href="{{ route('about') }}">О компании</a></li>
                    <li><a href="{{ route('events.index') }}">Экологические мероприятия</a></li>
                    <li><a href="{{ route('volunteer.index') }}">Как стать волонтёром</a></li>
                </ul>
            </div>

            <div>
                <h2 class="footer-heading">Контакты и соцсети</h2>
                <ul class="footer-list">
                    <li>Телефон: <a href="tel:+77172551234">+7 (7172) 55-12-34</a></li>
                    <li>Email: <a href="mailto:info@ecocity.kz">info@ecocity.kz</a></li>
                    <li><a href="#instagram">Instagram</a> · <a href="#telegram">Telegram</a> · <a href="#youtube">YouTube</a></li>
                </ul>
            </div>
        </div>

        <div class="footer-bottom">
            <span>© {{ date('Y') }} EcoCity. Все права защищены.</span>
            <span>Платформа волонтёрских экологических мероприятий</span>
        </div>
    </div>
</footer>
