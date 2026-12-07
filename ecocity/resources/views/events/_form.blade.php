@php
    use App\Support\DateTimeHelper;
    $isEdit = isset($event);
@endphp

<x-validation-errors />

@if ($isEdit)
    <input type="hidden" name="version" value="{{ old('version', $event->version) }}">
@endif

<div class="form-group">
    <label for="name" class="form-label">Название мероприятия <span class="form-required">*</span></label>
    <input
        id="name"
        type="text"
        name="name"
        value="{{ old('name', $event->name ?? '') }}"
        required
        minlength="5"
        maxlength="150"
        class="form-control @error('name') is-invalid @enderror"
        @error('name') aria-describedby="ev-name-err" @enderror
    >
    @error('name')
        <span id="ev-name-err" class="form-error">{{ $message }}</span>
    @enderror
</div>

<div class="form-grid-2">
    <div class="form-group">
        <label for="direction_id" class="form-label">Направление деятельности <span class="form-required">*</span></label>
        <select
            id="direction_id"
            name="direction_id"
            required
            class="form-select @error('direction_id') is-invalid @enderror"
            @error('direction_id') aria-describedby="ev-dir-err" @enderror
        >
            <option value="">Выберите направление</option>
            @foreach ($directions as $direction)
                <option
                    value="{{ $direction->id }}"
                    @selected((int) old('direction_id', $event->direction_id ?? 0) === (int) $direction->id)
                >
                    {{ $direction->name }}
                </option>
            @endforeach
        </select>
        @error('direction_id')
            <span id="ev-dir-err" class="form-error">{{ $message }}</span>
        @enderror
    </div>

    <div class="form-group">
        <label for="max_participants" class="form-label">Максимальное количество участников <span class="form-required">*</span></label>
        <input
            id="max_participants"
            type="number"
            name="max_participants"
            value="{{ old('max_participants', $event->max_participants ?? 20) }}"
            required
            min="{{ (int) config('ecocity.min_team_size', 2) }}"
            max="1000"
            class="form-control @error('max_participants') is-invalid @enderror"
            @error('max_participants') aria-describedby="ev-max-err" @enderror
        >
        @error('max_participants')
            <span id="ev-max-err" class="form-error">{{ $message }}</span>
        @enderror
    </div>
</div>

<div class="form-group">
    <label for="address" class="form-label">Адрес места проведения <span class="form-required">*</span></label>
    <input
        id="address"
        type="text"
        name="address"
        value="{{ old('address', $event->address ?? '') }}"
        required
        maxlength="255"
        class="form-control @error('address') is-invalid @enderror"
        @error('address') aria-describedby="ev-addr-err" @enderror
    >
    @error('address')
        <span id="ev-addr-err" class="form-error">{{ $message }}</span>
    @enderror
</div>

<div class="form-grid-2">
    <div class="form-group">
        <label for="starts_at" class="form-label">Дата и время начала (Asia/Almaty) <span class="form-required">*</span></label>
        <input
            id="starts_at"
            type="datetime-local"
            name="starts_at"
            value="{{ old('starts_at', $isEdit ? DateTimeHelper::toInputValue($event->starts_at) : '') }}"
            required
            class="form-control @error('starts_at') is-invalid @enderror"
            @error('starts_at') aria-describedby="ev-start-err" @enderror
        >
        @error('starts_at')
            <span id="ev-start-err" class="form-error">{{ $message }}</span>
        @enderror
    </div>

    <div class="form-group">
        <label for="ends_at" class="form-label">Дата и время окончания (Asia/Almaty) <span class="form-required">*</span></label>
        <input
            id="ends_at"
            type="datetime-local"
            name="ends_at"
            value="{{ old('ends_at', $isEdit ? DateTimeHelper::toInputValue($event->ends_at) : '') }}"
            required
            class="form-control @error('ends_at') is-invalid @enderror"
            @error('ends_at') aria-describedby="ev-end-err" @enderror
        >
        @error('ends_at')
            <span id="ev-end-err" class="form-error">{{ $message }}</span>
        @enderror
    </div>
</div>

<div class="form-grid-2">
    <div class="form-group">
        <label for="registration_starts_at" class="form-label">Начало регистрации (Asia/Almaty) <span class="form-required">*</span></label>
        <input
            id="registration_starts_at"
            type="datetime-local"
            name="registration_starts_at"
            value="{{ old('registration_starts_at', $isEdit ? DateTimeHelper::toInputValue($event->registration_starts_at) : '') }}"
            required
            class="form-control @error('registration_starts_at') is-invalid @enderror"
            @error('registration_starts_at') aria-describedby="ev-rstart-err" @enderror
        >
        @error('registration_starts_at')
            <span id="ev-rstart-err" class="form-error">{{ $message }}</span>
        @enderror
    </div>

    <div class="form-group">
        <label for="registration_ends_at" class="form-label">Окончание регистрации (Asia/Almaty) <span class="form-required">*</span></label>
        <input
            id="registration_ends_at"
            type="datetime-local"
            name="registration_ends_at"
            value="{{ old('registration_ends_at', $isEdit ? DateTimeHelper::toInputValue($event->registration_ends_at) : '') }}"
            required
            class="form-control @error('registration_ends_at') is-invalid @enderror"
            @error('registration_ends_at') aria-describedby="ev-rend-err" @enderror
        >
        @error('registration_ends_at')
            <span id="ev-rend-err" class="form-error">{{ $message }}</span>
        @enderror
    </div>
</div>

<div class="form-group">
    <label for="description" class="form-label">Описание <span class="form-required">*</span></label>
    <textarea
        id="description"
        name="description"
        rows="6"
        required
        minlength="50"
        maxlength="10000"
        class="form-textarea @error('description') is-invalid @enderror"
        @error('description') aria-describedby="ev-desc-err" @enderror
    >{{ old('description', $event->description ?? '') }}</textarea>
    @error('description')
        <span id="ev-desc-err" class="form-error">{{ $message }}</span>
    @enderror
</div>

<div class="form-group">
    <label for="image" class="form-label">Изображение (JPEG, PNG, WebP, до 2 МБ, от 800×450 px)</label>
    <input
        id="image"
        type="file"
        name="image"
        accept="image/jpeg,image/png,image/webp"
        class="form-control @error('image') is-invalid @enderror"
        @error('image') aria-describedby="ev-img-err" @enderror
    >
    @error('image')
        <span id="ev-img-err" class="form-error">{{ $message }}</span>
    @enderror

    @if ($isEdit && $event->image_card_path !== null)
        <div style="margin-top: 0.5rem;">
            <img src="{{ $event->cardImageUrl() }}" alt="Текущее изображение" width="240" height="135" style="border-radius: 6px;">
            <label class="choice-item" style="margin-top: 0.5rem;">
                <input type="checkbox" name="remove_image" value="1" @checked(old('remove_image'))>
                <span>Удалить изображение</span>
            </label>
        </div>
    @endif
</div>
