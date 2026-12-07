@extends('layouts.app')

@section('title', 'Смена пароля — EcoCity')

@section('content')
<div class="card" style="max-width:480px; margin:16px auto;">
    <h1 style="margin:0 0 8px; font-size:1.5rem;">Смена пароля</h1>
    <p style="margin:0 0 20px; color:var(--text-muted);">Введите текущий пароль и задайте новый пароль длиной не менее 8 символов.</p>

    <form method="POST" action="{{ route('profile.password.update') }}" class="form-grid">
        @csrf
        @method('PUT')

        <div class="form-group">
            <label for="current_password">Текущий пароль *</label>
            <input type="password" id="current_password" name="current_password" class="form-control" required autocomplete="current-password">
            @error('current_password') <span class="form-error">{{ $message }}</span> @enderror
        </div>

        <div class="form-group">
            <label for="password">Новый пароль * (минимум 8 символов)</label>
            <input type="password" id="password" name="password" class="form-control" required minlength="8" autocomplete="new-password">
            @error('password') <span class="form-error">{{ $message }}</span> @enderror
        </div>

        <div class="form-group">
            <label for="password_confirmation">Подтверждение нового пароля *</label>
            <input type="password" id="password_confirmation" name="password_confirmation" class="form-control" required minlength="8" autocomplete="new-password">
        </div>

        <div style="display:flex; gap:10px;">
            <button type="submit" class="btn btn-primary">Обновить пароль</button>
            @if(! auth()->user()->must_change_password)
                <a href="{{ route('profile.show') }}" class="btn btn-secondary">Отмена</a>
            @endif
        </div>
    </form>
</div>
@endsection
