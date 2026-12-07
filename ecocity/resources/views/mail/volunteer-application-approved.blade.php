@extends('layouts.email')

@section('subject', 'Заявка волонтёра EcoCity одобрена')

@section('content')
    <h1 style="font-size: 20px; color: #16452c; margin-top: 0;">Здравствуйте, {{ $application->name }}!</h1>
    <p>Ваша предварительная заявка волонтёра №{{ $application->id }} в сообществе EcoCity одобрена.</p>
    <p>Для вас создана учётная запись:</p>
    <ul>
        <li><strong>Электронная почта:</strong> {{ $application->email }}</li>
        <li><strong>Временный пароль:</strong> <code>{{ $temporaryPassword }}</code></li>
    </ul>
    <p>При первом входе в систему вам потребуется сменить временный пароль на собственный.</p>
    <p><a href="{{ route('login') }}" style="color: #1f7a4a; font-weight: bold;">Войти на платформу EcoCity</a></p>
@endsection
