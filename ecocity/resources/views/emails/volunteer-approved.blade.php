<!DOCTYPE html>
<html lang="ru">
<body style="font-family: sans-serif; color: #10261b; line-height: 1.5;">
    <h2>Здравствуйте, {{ $user->name }}!</h2>
    <p>Ваша заявка на участие в волонтёрском экологическом движении <strong>EcoCity</strong> одобрена администратором.</p>
    @if($isNewAccount)
        <p>Для вас создана учётная запись:</p>
        <ul>
            <li><strong>Email для входа:</strong> {{ $user->email }}</li>
            <li><strong>Временный пароль:</strong> {{ $temporaryPassword }}</li>
        </ul>
        <p>При первом входе система попросит вас установить собственный постоянный пароль.</p>
    @else
        <p>Вы можете войти в систему, используя вашу существующую учётную запись ({{ $user->email }}).</p>
    @endif
    <p><a href="{{ route('login') }}">Перейти ко входу в EcoCity</a></p>
</body>
</html>
