@extends('layouts.app')

@section('title', 'Как стать волонтёром — EcoCity')
@section('meta_description', 'Пошаговая инструкция и онлайн-заявка на вступление в волонтёрское движение EcoCity.')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Как стать волонтёром EcoCity</h1>
        <p class="page-subtitle">Заполните анкету волонтёра, и координатор свяжется с вами для подключения к платформе</p>
    </div>
</div>

<div class="grid-2" style="align-items:start;">
    <section class="card card-surface">
        <h2 style="margin-top:0;">Три шага до первой акции</h2>
        <div style="display:grid; gap:14px;">
            <div>
                <strong>1. Заполните анкету волонтёра</strong>
                <p style="margin:4px 0 0; color:var(--text-muted);">Укажите контактные данные, удобное время и интересующее экологическое направление.</p>
            </div>
            <div>
                <strong>2. Получите подтверждение и доступ</strong>
                <p style="margin:4px 0 0; color:var(--text-muted);">После проверки заявки администратор одобрит анкету и пришлёт данные для входа в личный кабинет.</p>
            </div>
            <div>
                <strong>3. Вступите в команду и выберите акцию</strong>
                <p style="margin:4px 0 0; color:var(--text-muted);">Участвуйте в субботниках вместе с командой единомышленников (от 2 до 10 человек).</p>
            </div>
        </div>
        <hr style="border:none; border-top:1px solid var(--border); margin:18px 0;">
        <p style="margin:0; font-size:0.92rem;">
            Уже готовы зарегистрироваться самостоятельно без ожидания?
            <a href="{{ route('register') }}">Создайте учётную запись прямо сейчас</a>.
        </p>
    </section>

    <section class="card">
        <h2 style="margin-top:0;">Заявка на вступление в волонтёры</h2>

        <form method="POST" action="{{ route('volunteer.submit') }}" class="form-grid" novalidate>
            @csrf

            <div class="hp-field" aria-hidden="true">
                <label for="website">Ваш сайт (не заполняйте это поле)</label>
                <input type="text" id="website" name="website" tabindex="-1" autocomplete="off">
            </div>

            <div class="form-group">
                <label for="full_name">Имя и фамилия *</label>
                <input type="text" id="full_name" name="full_name" class="form-control" value="{{ old('full_name') }}" required maxlength="120" placeholder="Например: Алия Нурланова">
                @error('full_name') <span class="form-error">{{ $message }}</span> @enderror
            </div>

            <div class="form-row-2">
                <div class="form-group">
                    <label for="email">Электронная почта *</label>
                    <input type="email" id="email" name="email" class="form-control" value="{{ old('email') }}" required maxlength="190" placeholder="volunteer@example.kz">
                    @error('email') <span class="form-error">{{ $message }}</span> @enderror
                </div>

                <div class="form-group">
                    <label for="phone">Номер телефона *</label>
                    <input type="tel" id="phone" name="phone" data-phone-mask class="form-control" value="{{ old('phone') }}" required placeholder="+7 (701) 123-45-67">
                    @error('phone') <span class="form-error">{{ $message }}</span> @enderror
                </div>
            </div>

            <div class="form-group">
                <span class="form-label">Формат участия *</span>
                <label class="checkbox-row">
                    <input type="radio" name="participation_format" value="individual" {{ old('participation_format', 'individual') === 'individual' ? 'checked' : '' }}>
                    <span>Индивидуально (присоединюсь к существующей команде на платформе)</span>
                </label>
                <label class="checkbox-row">
                    <input type="radio" name="participation_format" value="team" {{ old('participation_format') === 'team' ? 'checked' : '' }}>
                    <span>В составе новой команды</span>
                </label>
                @error('participation_format') <span class="form-error">{{ $message }}</span> @enderror
            </div>

            <div class="form-group" id="volunteer-team-group">
                <label for="team_name">Предполагаемое название команды *</label>
                <input type="text" id="team_name" name="team_name" class="form-control" value="{{ old('team_name') }}" maxlength="50" placeholder="Например: Зелёный квартал">
                <span class="form-hint">Обязательно при выборе командного формата участия (от 3 до 50 символов).</span>
                @error('team_name') <span class="form-error">{{ $message }}</span> @enderror
            </div>

            <div class="form-group">
                <label for="direction_id">Интересующее направление *</label>
                <select id="direction_id" name="direction_id" class="form-control" required>
                    <option value="">— Выберите направление —</option>
                    @foreach($directions as $dir)
                        <option value="{{ $dir->id }}" {{ (string) old('direction_id', $selectedDirection) === (string) $dir->id ? 'selected' : '' }}>
                            {{ $dir->name }}
                        </option>
                    @endforeach
                </select>
                @error('direction_id') <span class="form-error">{{ $message }}</span> @enderror
            </div>

            <div class="form-group">
                <span class="form-label">Удобное время для участия * (выберите минимум один вариант)</span>
                @php
                    $slots = [
                        'weekends' => 'Выходные дни (суббота, воскресенье)',
                        'mornings' => 'Утренние часы в будни',
                        'weekdays_evening' => 'Вечернее время в будни',
                        'flexible' => 'Гибкий график / по согласованию',
                    ];
                    $oldSlots = old('preferred_times', []);
                @endphp
                @foreach($slots as $slotKey => $slotLabel)
                    <label class="checkbox-row">
                        <input type="checkbox" name="preferred_times[]" value="{{ $slotKey }}" {{ in_array($slotKey, $oldSlots, true) ? 'checked' : '' }}>
                        <span>{{ $slotLabel }}</span>
                    </label>
                @endforeach
                @error('preferred_times') <span class="form-error">{{ $message }}</span> @enderror
            </div>

            <div class="form-group">
                <label for="comment">Дополнительный комментарий</label>
                <textarea id="comment" name="comment" class="form-control" maxlength="1000" placeholder="Расскажите о вашем опыте волонтёрства или пожеланиях">{{ old('comment') }}</textarea>
                @error('comment') <span class="form-error">{{ $message }}</span> @enderror
            </div>

            <div class="form-group">
                <label class="checkbox-row">
                    <input type="checkbox" name="consent" value="1" {{ old('consent') ? 'checked' : '' }} required>
                    <span>Даю согласие на обработку персональных данных для рассмотрения заявки волонтёра EcoCity *</span>
                </label>
                @error('consent') <span class="form-error">{{ $message }}</span> @enderror
            </div>

            <button type="submit" class="btn btn-primary">Отправить заявку волонтёра</button>
        </form>
    </section>
</div>
@endsection
