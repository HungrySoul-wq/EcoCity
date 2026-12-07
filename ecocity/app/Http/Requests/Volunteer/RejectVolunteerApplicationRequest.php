<?php

namespace App\Http\Requests\Volunteer;

use Illuminate\Foundation\Http\FormRequest;

class RejectVolunteerApplicationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->is_admin ?? false;
    }

    public function rules(): array
    {
        return [
            'reject_reason' => ['required', 'string', 'min:3', 'max:1000'],
        ];
    }
}
