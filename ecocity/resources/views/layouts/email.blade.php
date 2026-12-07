<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <title>@yield('subject', 'EcoCity')</title>
</head>
<body style="font-family: Arial, sans-serif; color: #1b2a21; background-color: #f7fbf8; margin: 0; padding: 24px;">
    <div style="max-width: 600px; margin: 0 auto; background: #ffffff; border: 1px solid #cde0d3; border-radius: 10px; padding: 24px;">
        <p style="font-size: 20px; font-weight: bold; color: #16452c; margin-top: 0;">EcoCity</p>
        @yield('content')
        <hr style="border: 0; border-top: 1px solid #cde0d3; margin: 24px 0 12px;">
        <p style="font-size: 13px; color: #4b5e52; margin: 0;">
            EcoCity · ул. Кенесары, д. 40, офис 12, г. Астана · info@ecocity.kz
        </p>
    </div>
</body>
</html>
