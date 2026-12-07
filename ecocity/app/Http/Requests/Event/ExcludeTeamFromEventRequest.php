<?php

namespace App\Http\Requests\Event;

use Illuminate\Foundation\Http\FormRequest;

class ExcludeTeamFromEventRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->is_admin ?? false;
    }

    public function rules(): array
    {
        return [
            'exclude_reason' => ['required', 'string', 'min:3', 'max:1000'],
        ];
    }
}
