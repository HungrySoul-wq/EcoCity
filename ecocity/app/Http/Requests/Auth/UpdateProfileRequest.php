<?php

namespace App\Http\Requests\Auth;

use App\Support\PhoneHelper;
use Illuminate\Foundation\Http\FormRequest;

class UpdateProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $userId = $this->user()->id;

        return [
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'phone' => [
                'required',
                'string',
                function (string $attribute, mixed $value, \Closure $fail) use ($userId): void {
                    $normalized = PhoneHelper::normalize((string) $value);
                    if (! $normalized) {
                        $fail('Введите корректный номер телефона в формате +7 (7XX) XXX-XX-XX.');
                        return;
                    }
                    if (\App\Models\User::where('phone', $normalized)->where('id', '!=', $userId)->exists()) {
                        $fail('Этот номер телефона уже используется другим пользователем.');
                    }
                },
            ],
        ];
    }
}
