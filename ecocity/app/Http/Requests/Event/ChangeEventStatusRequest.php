<?php

namespace App\Http\Requests\Event;

use App\Enums\EventStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ChangeEventStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->is_admin ?? false;
    }

    public function rules(): array
    {
        return [
            'status' => ['required', 'string', Rule::enum(EventStatus::class)],
            'cancel_reason' => ['nullable', 'string', 'max:1000', 'required_if:status,cancelled'],
        ];
    }
}
