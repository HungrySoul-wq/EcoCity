@extends('layouts.app')

@section('title', 'Редактирование команды — EcoCity')

@section('content')
<div class="card" style="max-width:560px; margin:12px auto;">
    <h1 style="margin:0 0 8px; font-size:1.55rem;">Редактирование команды «{{ $team->name }}»</h1>

    <form method="POST" action="{{ route('teams.update', $team) }}" class="form-grid">
        @csrf
        @method('PUT')

        <div class="form-group">
            <label for="name">Название команды * (от 3 до 50 символов)</label>
            <input type="text" id="name" name="name" class="form-control" value="{{ old('name', $team->name) }}" required minlength="3" maxlength="50">
            @error('name') <span class="form-error">{{ $message }}</span> @enderror
        </div>

        <div class="form-group">
            <label for="description">Описание команды</label>
            <textarea id="description" name="description" class="form-control" maxlength="1000">{{ old('description', $team->description) }}</textarea>
            @error('description') <span class="form-error">{{ $message }}</span> @enderror
        </div>

        <div style="display:flex; gap:10px; flex-wrap:wrap;">
            <button type="submit" class="btn btn-primary">Сохранить</button>
            <a href="{{ route('teams.show', $team) }}" class="btn btn-secondary">Отмена</a>
        </div>
    </form>
</div>
@endsection
