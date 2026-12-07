<?php

namespace App\Support;

use Closure;
use Illuminate\Validation\Rule;

class RegistrationRules
{
    public static function nameRules(): array
    {
        return [
            'required',
            'string',
            'min:2',
            'max:100',
            'regex:/^[\p{L}]+(?:[ -][\p{L}]+)+$/u',
        ];
    }

    public static function emailRules(?int $ignoreUserId = null, bool $checkUnique = true): array
    {
        $rules = [
            'required',
            'string',
            'email:rfc',
            'max:255',
        ];

        if ($checkUnique) {
            $unique = Rule::unique('users', 'email');
            if ($ignoreUserId !== null) {
                $unique->ignore($ignoreUserId);
            }
            $rules[] = $unique;
        }

        return $rules;
    }

    public static function phoneRules(?int $ignoreUserId = null, bool $checkUnique = true): array
    {
        $rules = [
            'required',
            'string',
            'max:30',
            function (string $attribute, mixed $value, Closure $fail): void {
                if (PhoneNumberNormalizer::normalize(is_string($value) ? $value : null) === null) {
                    $fail('Укажите корректный номер телефона в формате +7 (701) 123-45-67.');
                }
            },
        ];

        if ($checkUnique) {
            $unique = Rule::unique('users', 'phone');
            if ($ignoreUserId !== null) {
                $unique->ignore($ignoreUserId);
            }
            $rules[] = $unique;
        }

        return $rules;
    }

    public static function passwordRules(): array
    {
        return [
            'required',
            'string',
            'min:8',
            'max:255',
            'regex:/\p{L}/u',
            'regex:/\d/',
            'confirmed',
        ];
    }

    public static function messages(): array
    {
        return [
            'name.required' => 'Укажите имя и фамилию.',
            'name.min' => 'Имя должно содержать не менее 2 символов.',
            'name.max' => 'Имя не должно превышать 100 символов.',
            'name.regex' => 'Укажите минимум два слова. Допускаются только буквы, пробелы и дефисы.',

            'email.required' => 'Укажите электронную почту.',
            'email.email' => 'Укажите корректный адрес электронной почты.',
            'email.unique' => __('messages.email_taken'),

            'phone.required' => 'Укажите номер телефона.',
            'phone.unique' => 'Пользователь с таким номером телефона уже зарегистрирован.',

            'password.required' => 'Укажите пароль.',
            'password.min' => 'Пароль должен содержать не менее 8 символов.',
            'password.regex' => 'Пароль должен содержать минимум одну букву и одну цифру.',
            'password.confirmed' => 'Пароли не совпадают.',
        ];
    }

    public static function normalizeName(?string $name): ?string
    {
        if ($name === null) {
            return null;
        }

        return preg_replace('/\s+/u', ' ', trim($name));
    }

    public static function normalizeEmail(?string $email): ?string
    {
        if ($email === null) {
            return null;
        }

        return mb_strtolower(trim($email));
    }
}
