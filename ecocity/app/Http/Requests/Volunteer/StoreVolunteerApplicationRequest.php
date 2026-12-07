<?php

namespace App\Http\Requests\Volunteer;

use App\Support\PhoneHelper;
use Illuminate\Foundation\Http\FormRequest;

class StoreVolunteerApplicationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'website' => ['nullable', 'max:0'], // Honeypot anti-spam field
            'full_name' => ['required', 'string', 'min:2', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:190'],
            'phone' => [
                'required',
                'string',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (! PhoneHelper::isValid((string) $value)) {
                        $fail('Введите корректный номер телефона в формате +7 (7XX) XXX-XX-XX.');
                    }
                },
            ],
            'participation_format' => ['required', 'string', 'in:individual,team'],
            'team_name' => ['nullable', 'string', 'min:3', 'max:50', 'required_if:participation_format,team'],
            'direction_id' => ['required', 'integer', 'exists:directions,id'],
            'preferred_times' => ['required', 'array', 'min:1'],
            'preferred_times.*' => ['string', 'in:weekends,weekdays_evening,mornings,flexible'],
            'comment' => ['nullable', 'string', 'max:1000'],
            'consent' => ['accepted'],
        ];
    }
}
