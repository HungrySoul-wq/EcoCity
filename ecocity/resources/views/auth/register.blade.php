@extends('layouts.app')

@section('title', 'Регистрация волонтёра — EcoCity')

@section('content')
<div class="card" style="max-width:520px; margin:16px auto;">
    <h1 style="margin:0 0 8px; font-size:1.55rem;">Регистрация в EcoCity</h1>
    <p style="margin:0 0 20px; color:var(--text-muted);">Создайте личную учётную запись, чтобы создавать команды и участвовать в мероприятиях.</p>

    <form method="POST" action="{{ route('register.submit') }}" class="form-grid" novalidate>
        @csrf

        <div class="form-group">
            <label for="name">Имя и фамилия *</label>
            <input type="text" id="name" name="name" class="form-control" value="{{ old('name') }}" required maxlength="120" autocomplete="name">
            @error('name') <span class="form-error">{{ $message }}</span> @enderror
        </div>

        <div class="form-group">
            <label for="email">Электронная почта *</label>
            <input type="email" id="email" name="email" class="form-control" value="{{ old('email') }}" required maxlength="190" autocomplete="email">
            @error('email') <span class="form-error">{{ $message }}</span> @enderror
        </div>

        <div class="form-group">
            <label for="phone">Номер телефона *</label>
            <input type="tel" id="phone" name="phone" data-phone-mask class="form-control" value="{{ old('phone') }}" required placeholder="+7 (701) 123-45-67" autocomplete="tel">
            @error('phone') <span class="form-error">{{ $message }}</span> @enderror
        </div>

        <div class="form-row-2">
            <div class="form-group">
                <label for="password">Пароль * (минимум 8 символов)</label>
                <input type="password" id="password" name="password" class="form-control" required minlength="8" autocomplete="new-password">
                @error('password') <span class="form-error">{{ $message }}</span> @enderror
            </div>

            <div class="form-group">
                <label for="password_confirmation">Подтверждение пароля *</label>
                <input type="password" id="password_confirmation" name="password_confirmation" class="form-control" required minlength="8" autocomplete="new-password">
            </div>
        </div>

        <label class="checkbox-row">
            <input type="checkbox" name="consent" value="1" {{ old('consent') ? 'checked' : '' }} required>
            <span>Согласен на обработку персональных данных в соответствии с правилами платформы EcoCity *</span>
        </label>
        @error('consent') <span class="form-error">{{ $message }}</span> @enderror

        <button type="submit" class="btn btn-primary" style="width:100%;">Зарегистрироваться</button>
    </form>

    <p style="margin:18px 0 0; text-align:center; font-size:0.92rem;">
        Уже зарегистрированы? <a href="{{ route('login') }}">Войти в систему</a>
    </p>
</div>
@endsection
