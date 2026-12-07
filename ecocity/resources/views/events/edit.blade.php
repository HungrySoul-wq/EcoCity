@extends('layouts.app')

@section('title', 'Редактирование мероприятия — EcoCity')

@section('content')
@php
    use App\Support\DateTimeHelper;
@endphp
<div class="page-header">
    <div>
        <h1 class="page-title">Редактирование: {{ $event->title }}</h1>
        <p class="page-subtitle">Версия записи: #{{ $event->version }} · Часовой пояс Asia/Almaty</p>
    </div>
    <a href="{{ route('events.show', $event) }}" class="btn btn-secondary">← К карточке мероприятия</a>
</div>

<div class="card" style="max-width:780px;">
    <form method="POST" action="{{ route('events.update', $event) }}" enctype="multipart/form-data" class="form-grid">
        @csrf
        @method('PUT')
        <input type="hidden" name="version" value="{{ old('version', $event->version) }}">

        <div class="form-group">
            <label for="title">Название мероприятия *</label>
            <input type="text" id="title" name="title" class="form-control" value="{{ old('title', $event->title) }}" required minlength="5" maxlength="150">
            @error('title') <span class="form-error">{{ $message }}</span> @enderror
        </div>

        <div class="form-row-2">
            <div class="form-group">
                <label for="direction_id">Направление деятельности *</label>
                <select id="direction_id" name="direction_id" class="form-control" required>
                    @foreach($directions as $dir)
                        <option value="{{ $dir->id }}" {{ (string) old('direction_id', $event->direction_id) === (string) $dir->id ? 'selected' : '' }}>{{ $dir->name }}</option>
                    @endforeach
                </select>
                @error('direction_id') <span class="form-error">{{ $message }}</span> @enderror
            </div>

            <div class="form-group">
                <label for="max_participants">Лимит участников (занято сейчас: {{ $event->occupiedSeats() }}) *</label>
                <input type="number" id="max_participants" name="max_participants" class="form-control" value="{{ old('max_participants', $event->max_participants) }}" required min="{{ max(2, $event->occupiedSeats()) }}" max="10000">
                @error('max_participants') <span class="form-error">{{ $message }}</span> @enderror
            </div>
        </div>

        <div class="form-group">
            <label for="location">Адрес / место проведения *</label>
            <input type="text" id="location" name="location" class="form-control" value="{{ old('location', $event->location) }}" required minlength="5" maxlength="255">
            @error('location') <span class="form-error">{{ $message }}</span> @enderror
        </div>

        <div class="form-row-2">
            <div class="form-group">
                <label for="starts_at">Начало мероприятия (Asia/Almaty) *</label>
                <input type="datetime-local" id="starts_at" name="starts_at" class="form-control" value="{{ old('starts_at', DateTimeHelper::toInput($event->starts_at)) }}" required>
                @error('starts_at') <span class="form-error">{{ $message }}</span> @enderror
            </div>

            <div class="form-group">
                <label for="ends_at">Окончание мероприятия *</label>
                <input type="datetime-local" id="ends_at" name="ends_at" class="form-control" value="{{ old('ends_at', DateTimeHelper::toInput($event->ends_at)) }}" required>
                @error('ends_at') <span class="form-error">{{ $message }}</span> @enderror
            </div>
        </div>

        <div class="form-row-2">
            <div class="form-group">
                <label for="registration_starts_at">Открытие регистрации *</label>
                <input type="datetime-local" id="registration_starts_at" name="registration_starts_at" class="form-control" value="{{ old('registration_starts_at', DateTimeHelper::toInput($event->registration_starts_at)) }}" required>
                @error('registration_starts_at') <span class="form-error">{{ $message }}</span> @enderror
            </div>

            <div class="form-group">
                <label for="registration_ends_at">Закрытие регистрации *</label>
                <input type="datetime-local" id="registration_ends_at" name="registration_ends_at" class="form-control" value="{{ old('registration_ends_at', DateTimeHelper::toInput($event->registration_ends_at)) }}" required>
                @error('registration_ends_at') <span class="form-error">{{ $message }}</span> @enderror
            </div>
        </div>

        <div class="form-group">
            <label for="description">Описание мероприятия *</label>
            <textarea id="description" name="description" class="form-control" rows="5" required minlength="10">{{ old('description', $event->description) }}</textarea>
            @error('description') <span class="form-error">{{ $message }}</span> @enderror
        </div>

        <div class="form-group">
            <label for="image">Заменить изображение (JPG/PNG/WebP, не менее 800×450, до 2 МБ)</label>
            <input type="file" id="image" name="image" class="form-control" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
            @error('image') <span class="form-error">{{ $message }}</span> @enderror
        </div>

        <div style="display:flex; gap:10px; flex-wrap:wrap;">
            <button type="submit" class="btn btn-primary">Сохранить изменения</button>
            <a href="{{ route('events.show', $event) }}" class="btn btn-secondary">Отмена</a>
        </div>
    </form>
</div>
@endsection
