@extends('layouts.app')

@section('title', 'Как стать волонтёром | EcoCity')
@section('meta_description', 'Пошаговая инструкция для волонтёров EcoCity и форма предварительной заявки на вступление в сообщество.')
@section('canonical', route('volunteer.index'))
@section('og_tags')
    <meta property="og:title" content="Как стать волонтёром EcoCity">
    <meta property="og:description" content="Пять шагов к участию в экологических мероприятиях EcoCity и форма предварительной заявки.">
    <meta property="og:image" content="{{ asset('assets/images/volunteer.jpg') }}">
    <meta property="og:url" content="{{ route('volunteer.index') }}">
@endsection

@section('content')
    <div class="section-header">
        <div>
            <h1>Как стать волонтёром</h1>
            <p>Присоединиться к волонтёрскому движению EcoCity можно за пять простых шагов.</p>
        </div>
    </div>

    <div class="grid-2 section-block">
        <section class="card" aria-labelledby="instruction-heading">
            <h2 id="instruction-heading">Инструкция для волонтёров</h2>
            <ol class="steps-list">
                <li class="step-item">
                    <span class="step-number" aria-hidden="true">1</span>
                    <div>
                        <strong>Ознакомьтесь с деятельностью EcoCity</strong>
                        <p>Изучите направления работы и правила участия в городских экологических акциях.</p>
                    </div>
                </li>
                <li class="step-item">
                    <span class="step-number" aria-hidden="true">2</span>
                    <div>
                        <strong>Подайте предварительную заявку</strong>
                        <p>Заполните форму на этой странице или сразу <a href="{{ route('register') }}">зарегистрируйтесь на платформе</a>.</p>
                    </div>
                </li>
                <li class="step-item">
                    <span class="step-number" aria-hidden="true">3</span>
                    <div>
                        <strong>Создайте команду или вступите в существующую</strong>
                        <p>Участие в мероприятиях возможно только в составе команды.</p>
                    </div>
                </li>
                <li class="step-item">
                    <span class="step-number" aria-hidden="true">4</span>
                    <div>
                        <strong>Выберите подходящее мероприятие</strong>
                        <p>Ознакомьтесь с календарём акций и свободными местами.</p>
                    </div>
                </li>
                <li class="step-item">
                    <span class="step-number" aria-hidden="true">5</span>
                    <div>
                        <strong>Примите участие в составе команды</strong>
                        <p>Приходите на площадку в выбранное время — инвентарь и инструктаж предоставляются на месте.</p>
                    </div>
                </li>
            </ol>

            <img
                src="{{ asset('assets/images/volunteer.jpg') }}"
                alt="Волонтёры EcoCity готовятся к уборке парка"
                class="hero-image"
                style="margin-top: 1.25rem;"
                width="1200"
                height="800"
            >
        </section>

        <section class="card" aria-labelledby="volunteer-form-heading">
            <h2 id="volunteer-form-heading">Предварительная заявка волонтёра</h2>

            @if (! $showApplicationForm)
                <div class="alert alert-info" role="status">
                    Вы уже являетесь участником сообщества EcoCity.
                </div>
                <p>Управляйте командой, подавайте заявки на вступление или создайте собственную команду в разделе команд.</p>
                <a href="{{ route('teams.index') }}" class="btn btn-primary">Перейти к командам</a>
            @else
                <p class="form-hint">Поля, отмеченные звёздочкой (<span class="form-required">*</span>), обязательны для заполнения.</p>

                <x-validation-errors />

                @if ($errors->has('email') && str_contains($errors->first('email'), 'уже зарегистрирован'))
                    <div class="alert alert-info">
                        Учётная запись с таким адресом уже существует.
                        <a href="{{ route('login') }}">Перейти на страницу входа</a>.
                    </div>
                @endif

                <form method="POST" action="{{ route('volunteer.store') }}" class="form-stack">
                    @csrf

                    <div class="honeypot-field" aria-hidden="true">
                        <label for="website">Оставьте это поле пустым</label>
                        <input id="website" type="text" name="website" value="{{ old('website') }}" tabindex="-1" autocomplete="off">
                    </div>

                    <div class="form-group">
                        <label for="name" class="form-label">Имя и фамилия <span class="form-required">*</span></label>
                        <input
                            id="name"
                            type="text"
                            name="name"
                            value="{{ old('name') }}"
                            required
                            placeholder="Например: Айгерим Садыкова"
                            class="form-control @error('name') is-invalid @enderror"
                            @error('name') aria-describedby="name-error" @enderror
                        >
                        @error('name')
                            <span id="name-error" class="form-error">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="form-group">
                        <label for="email" class="form-label">Электронная почта <span class="form-required">*</span></label>
                        <input
                            id="email"
                            type="email"
                            name="email"
                            value="{{ old('email') }}"
                            required
                            placeholder="name@example.com"
                            class="form-control @error('email') is-invalid @enderror"
                            @error('email') aria-describedby="email-error" @enderror
                        >
                        @error('email')
                            <span id="email-error" class="form-error">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="form-group">
                        <label for="phone" class="form-label">Номер телефона <span class="form-required">*</span></label>
                        <input
                            id="phone"
                            type="tel"
                            name="phone"
                            value="{{ old('phone') }}"
                            required
                            placeholder="+7 (701) 123-45-67"
                            class="form-control @error('phone') is-invalid @enderror"
                            @error('phone') aria-describedby="phone-error" @enderror
                        >
                        @error('phone')
                            <span id="phone-error" class="form-error">{{ $message }}</span>
                        @enderror
                    </div>

                    <fieldset class="form-group" style="border: 0; padding: 0; margin: 0;">
                        <legend class="form-label">Формат участия <span class="form-required">*</span></legend>
                        <div class="choice-group" @error('participation_format') aria-describedby="format-error" @enderror>
                            <label class="choice-item">
                                <input
                                    type="radio"
                                    name="participation_format"
                                    value="individual"
                                    required
                                    @checked(old('participation_format', 'individual') === 'individual')
                                >
                                <span>Индивидуальное участие</span>
                            </label>
                            <label class="choice-item">
                                <input
                                    type="radio"
                                    name="participation_format"
                                    value="team"
                                    required
                                    @checked(old('participation_format') === 'team')
                                >
                                <span>Участие в составе команды</span>
                            </label>
                        </div>
                        @error('participation_format')
                            <span id="format-error" class="form-error">{{ $message }}</span>
                        @enderror
                    </fieldset>

                    <div class="form-group">
                        <label for="team_name" class="form-label">Название команды</label>
                        <input
                            id="team_name"
                            type="text"
                            name="team_name"
                            value="{{ old('team_name') }}"
                            placeholder="Заполняется при участии в составе команды"
                            class="form-control @error('team_name') is-invalid @enderror"
                            @error('team_name') aria-describedby="team-name-error" @enderror
                        >
                        <span class="form-hint">Обязательно только при выборе формата «Участие в составе команды».</span>
                        @error('team_name')
                            <span id="team-name-error" class="form-error">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="form-group">
                        <label for="preferred_direction_id" class="form-label">Предпочтительное направление <span class="form-required">*</span></label>
                        <select
                            id="preferred_direction_id"
                            name="preferred_direction_id"
                            required
                            class="form-select @error('preferred_direction_id') is-invalid @enderror"
                            @error('preferred_direction_id') aria-describedby="direction-error" @enderror
                        >
                            <option value="">Выберите направление</option>
                            @foreach ($directions as $direction)
                                <option
                                    value="{{ $direction->id }}"
                                    @selected((int) old('preferred_direction_id') === (int) $direction->id)
                                >
                                    {{ $direction->name }}
                                </option>
                            @endforeach
                        </select>
                        @error('preferred_direction_id')
                            <span id="direction-error" class="form-error">{{ $message }}</span>
                        @enderror
                    </div>

                    <fieldset class="form-group" style="border: 0; padding: 0; margin: 0;">
                        <legend class="form-label">Удобное время для участия <span class="form-required">*</span></legend>
                        @php
                            $oldAvailabilities = old('availabilities', []);
                        @endphp
                        <div class="choice-group" @error('availabilities') aria-describedby="availabilities-error" @enderror>
                            @foreach (['Будние дни утром', 'Будние дни вечером', 'Выходные дни'] as $slot)
                                <label class="choice-item">
                                    <input
                                        type="checkbox"
                                        name="availabilities[]"
                                        value="{{ $slot }}"
                                        @checked(in_array($slot, $oldAvailabilities, true))
                                    >
                                    <span>{{ $slot }}</span>
                                </label>
                            @endforeach
                        </div>
                        @error('availabilities')
                            <span id="availabilities-error" class="form-error">{{ $message }}</span>
                        @enderror
                    </fieldset>

                    <div class="form-group">
                        <label for="comment" class="form-label">Комментарий</label>
                        <textarea
                            id="comment"
                            name="comment"
                            rows="3"
                            maxlength="1000"
                            class="form-textarea @error('comment') is-invalid @enderror"
                            @error('comment') aria-describedby="comment-error" @enderror
                        >{{ old('comment') }}</textarea>
                        @error('comment')
                            <span id="comment-error" class="form-error">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="form-group">
                        <label class="choice-item">
                            <input
                                id="consent"
                                type="checkbox"
                                name="consent"
                                value="1"
                                required
                                @checked(old('consent'))
                                @error('consent') aria-describedby="consent-error" @enderror
                            >
                            <span>Я согласен(а) на обработку персональных данных <span class="form-required">*</span></span>
                        </label>
                        @error('consent')
                            <span id="consent-error" class="form-error">{{ $message }}</span>
                        @enderror
                    </div>

                    <button type="submit" class="btn btn-primary">Отправить заявку</button>
                </form>
            @endif
        </section>
    </div>
@endsection
