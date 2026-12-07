@extends('layouts.app')

@section('title', 'Создание команды — EcoCity')

@section('content')
<div class="card" style="max-width:560px; margin:12px auto;">
    <h1 style="margin:0 0 8px; font-size:1.55rem;">Создание новой команды</h1>
    <p style="margin:0 0 20px; color:var(--text-muted);">Вы автоматически станете капитаном созданной команды. Для регистрации на мероприятия потребуется минимум {{ config('ecocity.min_team_size', 2) }} участника.</p>

    <form method="POST" action="{{ route('teams.store') }}" class="form-grid">
        @csrf

        <div class="form-group">
            <label for="name">Название команды * (от 3 до 50 символов)</label>
            <input type="text" id="name" name="name" class="form-control" value="{{ old('name') }}" required minlength="3" maxlength="50">
            @error('name') <span class="form-error">{{ $message }}</span> @enderror
        </div>

        <div class="form-group">
            <label for="description">Описание и цели команды</label>
            <textarea id="description" name="description" class="form-control" maxlength="1000" placeholder="Расскажите о вашей команде">{{ old('description') }}</textarea>
            @error('description') <span class="form-error">{{ $message }}</span> @enderror
        </div>

        <div style="display:flex; gap:10px; flex-wrap:wrap;">
            <button type="submit" class="btn btn-primary">Создать команду</button>
            <a href="{{ route('teams.index') }}" class="btn btn-secondary">Отмена</a>
        </div>
    </form>
</div>
@endsection
