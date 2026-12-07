<?php

namespace App\Http\Requests\Auth;

use App\Support\PhoneHelper;
use Illuminate\Foundation\Http\FormRequest;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:190'],
            'phone' => [
                'required',
                'string',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    $normalized = PhoneHelper::normalize((string) $value);
                    if (! $normalized) {
                        $fail('Введите корректный номер телефона в формате +7 (7XX) XXX-XX-XX.');
                        return;
                    }
                    if (\App\Models\User::where('phone', $normalized)->exists()) {
                        $fail('Этот номер телефона уже зарегистрирован в системе.');
                    }
                },
            ],
            'password' => ['required', 'string', 'min:8', 'max:128', 'confirmed'],
            'consent' => ['accepted'],
        ];
    }
}
