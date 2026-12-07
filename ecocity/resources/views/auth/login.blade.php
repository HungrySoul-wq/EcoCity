@extends('layouts.app')

@section('title', 'Вход в систему — EcoCity')

@section('content')
<div class="card" style="max-width:460px; margin:16px auto;">
    <h1 style="margin:0 0 8px; font-size:1.55rem;">Вход в EcoCity</h1>
    <p style="margin:0 0 20px; color:var(--text-muted);">Введите адрес электронной почты и пароль вашей учётной записи.</p>

    <form method="POST" action="{{ route('login.submit') }}" class="form-grid" novalidate>
        @csrf

        <div class="form-group">
            <label for="email">Электронная почта</label>
            <input type="email" id="email" name="email" class="form-control" value="{{ old('email') }}" required autofocus autocomplete="email">
            @error('email') <span class="form-error">{{ $message }}</span> @enderror
        </div>

        <div class="form-group">
            <label for="password">Пароль</label>
            <input type="password" id="password" name="password" class="form-control" required autocomplete="current-password">
            @error('password') <span class="form-error">{{ $message }}</span> @enderror
        </div>

        <label class="checkbox-row">
            <input type="checkbox" name="remember" value="1" {{ old('remember') ? 'checked' : '' }}>
            <span>Запомнить меня на этом устройстве</span>
        </label>

        <button type="submit" class="btn btn-primary" style="width:100%;">Войти</button>
    </form>

    <p style="margin:18px 0 0; text-align:center; font-size:0.92rem;">
        Ещё нет учётной записи? <a href="{{ route('register') }}">Зарегистрироваться</a>
    </p>
</div>
@endsection
